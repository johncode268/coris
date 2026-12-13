<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string}> */
    private const DEFAULTS = [
        'activation_deposit_xof' => ['100000', 'integer'],
        'withdrawal_deposit_cumulative_xof' => ['500000', 'integer'],
        'withdrawal_wait_days' => ['230', 'integer'],
        'deposit_min_xof' => ['10000', 'integer'],
        'deposit_max_xof' => ['5000000', 'integer'],
        'withdrawal_min_xof' => ['20000', 'integer'],
        'trading_fee_bps' => ['50', 'integer'],
        'xof_xaf_rate' => ['1.000000', 'decimal'],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => [$value, $type]) {
            DB::table('settings')->insertOrIgnore([
                'setting_key' => $key,
                'setting_value' => $value,
                'value_type' => $type,
                'updated_at' => now(),
            ]);
        }
    }
}
