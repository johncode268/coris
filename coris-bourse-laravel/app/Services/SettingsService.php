<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SettingHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SettingsService
{
    public function activationDepositXof(): int
    {
        $value = Setting::query()->whereKey('activation_deposit_xof')->value('setting_value');
        $amount = (int) $value;

        return $amount > 0 ? $amount : (int) config('coris.activation.default_deposit_xof', 100000);
    }

    public function setActivationDepositXof(int $amount, string $reason, User $actor): void
    {
        $minimum = (int) config('coris.activation.minimum_deposit_xof', 10000);
        $maximum = (int) config('coris.activation.maximum_deposit_xof', 10000000);

        if ($amount < $minimum || $amount > $maximum) {
            throw new InvalidArgumentException('Le montant du dépôt d’activation est hors limites.');
        }

        if (mb_strlen(trim($reason)) < 8 || mb_strlen($reason) > 1000) {
            throw new InvalidArgumentException('Un motif détaillé est obligatoire.');
        }

        DB::transaction(function () use ($amount, $reason, $actor) {
            $setting = Setting::query()->whereKey('activation_deposit_xof')->lockForUpdate()->first();
            $oldValue = $setting?->setting_value;

            if (! $setting) {
                $setting = new Setting;
                $setting->setting_key = 'activation_deposit_xof';
                $setting->value_type = 'integer';
            }

            $setting->setting_value = (string) $amount;
            $setting->updated_by = $actor->id;
            $setting->updated_at = now();
            $setting->save();

            SettingHistory::query()->create([
                'setting_key' => 'activation_deposit_xof',
                'old_value' => $oldValue ?? '0',
                'new_value' => (string) $amount,
                'changed_by' => $actor->id,
                'reason' => trim($reason),
                'changed_at' => now(),
            ]);
        });
    }
}
