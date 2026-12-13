<?php

namespace App\Services;

use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\User;
use App\Models\Withdrawal;
use App\Support\Crypto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly SettingsService $settings,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Enregistre une demande de retrait pour le compte d'un investisseur.
     * L'opération est initiée par un administrateur ou un super-administrateur.
     * Aucun fonds n'est réservé, débité ou payé à ce stade.
     */
    public function requestForUser(User $actor, User $target, int $amountXof, string $idempotencyInput, string $operator, string $phone): Withdrawal
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyInput)) {
            throw new WithdrawalServiceException('invalid_withdrawal_request', 422, 'La clé anti-doublon est invalide.');
        }

        $minimum = $this->minimumXof();

        if ($amountXof < $minimum
            || preg_match('/^[A-Za-z0-9][A-Za-z0-9 .&\'()_-]{0,79}$/', $operator) !== 1
            || preg_match('/^\+237[0-9]{9}$/', $phone) !== 1) {
            throw new WithdrawalServiceException(
                'invalid_withdrawal_request',
                422,
                'Saisis un montant d’au moins '.number_format($minimum, 0, ',', ' ').' XOF, un opérateur et un numéro camerounais valides.',
            );
        }

        $idempotencyKey = hash('sha256', $target->id."\0".strtolower($idempotencyInput));
        $phoneLast4 = substr($phone, -4);

        return DB::transaction(function () use ($actor, $target, $amountXof, $idempotencyKey, $operator, $phone, $phoneLast4) {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($locked->role?->value !== 'investor') {
                throw new WithdrawalServiceException('withdrawal_target_invalid', 404, 'Ce compte investisseur est introuvable.');
            }

            if ($locked->status?->value !== 'active' || $locked->latestKycSubmission?->status?->value !== 'approved') {
                throw new WithdrawalServiceException('withdrawal_kyc_required', 403, 'Le compte doit avoir un dossier KYC approuvé et être actif pour initier un retrait.');
            }

            $existing = Withdrawal::query()
                ->where('user_id', $locked->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $same = (int) $existing->amount_xof === $amountXof
                    && $existing->destination_operator === $operator
                    && $existing->destination_last4 === $phoneLast4;

                if (! $same) {
                    throw new WithdrawalServiceException('withdrawal_idempotency_conflict', 409, 'Cette référence a déjà été utilisée pour une autre demande.');
                }

                return $existing;
            }

            $open = Withdrawal::query()
                ->where('user_id', $locked->id)
                ->whereIn('status', ['requested', 'reserved', 'approved', 'executing'])
                ->lockForUpdate()
                ->exists();

            if ($open) {
                throw new WithdrawalServiceException('withdrawal_already_open', 409, 'Une demande de retrait est déjà en cours d’examen pour ce client.');
            }

            $cumulative = (int) Deposit::query()
                ->where('user_id', $locked->id)
                ->where('status', 'confirmed')
                ->whereNotNull('provider_verified_at')
                ->where('provider', '<>', 'admin_manual_ledger')
                ->sum('amount_xof');

            if ($cumulative < $this->depositsThresholdXof()) {
                throw new WithdrawalServiceException('withdrawal_deposit_threshold', 409, 'Les dépôts confirmés requis pour un retrait ne sont pas encore atteints.');
            }

            $activationDate = Account::query()->where('user_id', $locked->id)->first()?->activated_at
                ?? $locked->latestKycSubmission?->reviewed_at
                ?? $locked->created_at;

            $waitingDays = $this->waitingDays();

            if ($activationDate === null || $activationDate->copy()->addDays($waitingDays)->isFuture()) {
                throw new WithdrawalServiceException('withdrawal_waiting_period', 409, 'Le délai requis depuis l’activation du compte n’est pas encore écoulé.');
            }

            $rate = $this->xofXafRate();

            $withdrawal = Withdrawal::query()->create([
                'user_id' => $locked->id,
                'public_reference' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'provider' => 'manual_review',
                'amount_xof' => $amountXof,
                'amount_xaf' => (int) round($amountXof * $rate),
                'fx_rate' => $rate,
                'fee_xof' => 0,
                'fee_bearer' => 'undefined',
                'destination_country' => (string) config('coris.withdrawals.destination_country', 'CM'),
                'destination_phone_ciphertext' => Crypto::encryptWithdrawalDestination($phone),
                'destination_operator' => $operator,
                'destination_last4' => $phoneLast4,
                'status' => WithdrawalStatus::Requested,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            $this->audit->record(
                'withdrawal.booked',
                'withdrawal',
                $withdrawal->public_reference,
                null,
                [
                    'user_id' => $locked->id,
                    'amount_xof' => $amountXof,
                    'destination_country' => $withdrawal->destination_country,
                    'operator' => $operator,
                    'status' => 'requested',
                    'booked_by' => $actor->id,
                ],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($locked, 'withdrawal.booked', [
                'public_reference' => $withdrawal->public_reference,
                'amount_xof' => $amountXof,
                'status' => 'requested',
            ]);

            return $withdrawal;
        });
    }

    public function reject(User $actor, string $publicReference, string $reason): Withdrawal
    {
        return DB::transaction(function () use ($actor, $publicReference, $reason) {
            $withdrawal = Withdrawal::query()
                ->where('public_reference', $publicReference)
                ->lockForUpdate()
                ->first();

            if (! $withdrawal || $withdrawal->status !== WithdrawalStatus::Requested) {
                throw new WithdrawalServiceException('withdrawal_not_pending', 409, 'Cette demande n’est plus en attente de décision.');
            }

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Rejected,
                'decision_reason' => $reason,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ])->save();

            $this->audit->record(
                'withdrawal.rejected',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => 'requested'],
                ['status' => 'rejected', 'reason' => $reason],
                $actor->id,
                $actor->role?->value,
            );

            $owner = User::query()->whereKey($withdrawal->user_id)->first();

            if ($owner !== null) {
                $this->notifications->queue($owner, 'withdrawal.rejected', [
                    'public_reference' => $withdrawal->public_reference,
                    'reason' => $reason,
                    'status' => 'rejected',
                ]);
            }

            return $withdrawal;
        });
    }

    /**
     * @return array{public_reference: string, country: string, operator: string, phone: string}
     */
    public function revealDestination(User $actor, string $publicReference): array
    {
        $withdrawal = Withdrawal::query()->where('public_reference', $publicReference)->first();

        if (! $withdrawal || ! $withdrawal->status?->isOpen()) {
            throw new WithdrawalServiceException('withdrawal_destination_unavailable', 404, 'Les coordonnées ne sont pas disponibles pour cette demande.');
        }

        try {
            $phone = Crypto::decryptWithdrawalDestination((string) $withdrawal->destination_phone_ciphertext);
        } catch (\Throwable) {
            throw new WithdrawalServiceException('withdrawal_destination_unavailable', 503, 'Les coordonnées ne peuvent pas être consultées maintenant.');
        }

        $last4 = (string) $withdrawal->destination_last4;

        if (preg_match('/^\+237[0-9]{9}$/', $phone) !== 1 || substr($phone, -4) !== $last4) {
            throw new WithdrawalServiceException('withdrawal_destination_unavailable', 503, 'Les coordonnées ne peuvent pas être consultées maintenant.');
        }

        $this->audit->record(
            'withdrawal.destination_viewed',
            'withdrawal',
            $withdrawal->public_reference,
            null,
            ['operator' => $withdrawal->destination_operator],
            $actor->id,
            $actor->role?->value,
        );

        return [
            'public_reference' => $withdrawal->public_reference,
            'country' => (string) $withdrawal->destination_country,
            'operator' => (string) $withdrawal->destination_operator,
            'phone' => $phone,
        ];
    }

    private function minimumXof(): int
    {
        $value = DB::table('settings')->where('setting_key', 'withdrawal_min_xof')->value('setting_value');
        $minimum = is_numeric($value) ? (int) $value : 0;

        return $minimum > 0 ? $minimum : (int) config('coris.withdrawals.minimum_xof', 20_000);
    }

    private function depositsThresholdXof(): int
    {
        $value = DB::table('settings')->where('setting_key', 'withdrawal_deposit_cumulative_xof')->value('setting_value');
        $threshold = is_numeric($value) ? (int) $value : 0;

        return $threshold > 0 ? $threshold : (int) config('coris.withdrawals.deposits_threshold_xof', 500_000);
    }

    private function waitingDays(): int
    {
        $value = DB::table('settings')->where('setting_key', 'withdrawal_wait_days')->value('setting_value');
        $days = is_numeric($value) ? (int) $value : -1;

        return $days >= 0 ? $days : (int) config('coris.withdrawals.waiting_days', 230);
    }

    private function xofXafRate(): float
    {
        $value = DB::table('settings')->where('setting_key', 'xof_xaf_rate')->value('setting_value');
        $rate = is_numeric($value) ? (float) $value : 1.0;

        return $rate > 0 ? $rate : 1.0;
    }
}
