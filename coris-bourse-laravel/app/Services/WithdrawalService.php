<?php

namespace App\Services;

use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\User;
use App\Models\Withdrawal;
use App\Support\Crypto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalService
{
    private const HOLD_ACCOUNT = 'withdrawal_hold_xof';

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly LedgerService $ledger,
    ) {}

    /**
     * Enregistre une demande de retrait pour le compte d'un investisseur.
     * L'opération est initiée par un membre du personnel habilité.
     * Aucun fonds n'est réservé, débité ou payé à ce stade.
     */
    public function requestForUser(User $actor, User $target, int $amountXof, string $idempotencyInput, string $operator, string $phone): Withdrawal
    {
        return $this->createRequest($actor, $target, $amountXof, $idempotencyInput, $operator, $phone, true);
    }

    /**
     * Demande de retrait initiée par l'investisseur lui-même. La demande reste
     * `requested` : seule l'administration peut l'approuver, la mettre en
     * exécution ou constater le paiement.
     */
    public function requestByInvestor(User $investor, int $amountXof, string $idempotencyInput, string $operator, string $phone): Withdrawal
    {
        return $this->createRequest($investor, $investor, $amountXof, $idempotencyInput, $operator, $phone, false);
    }

    private function createRequest(
        User $actor,
        User $target,
        int $amountXof,
        string $idempotencyInput,
        string $operator,
        string $phone,
        bool $bookedByStaff,
    ): Withdrawal {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyInput)) {
            throw new WithdrawalServiceException('invalid_idempotency_key', 422, 'La clé d’idempotence doit être un UUID v4.');
        }

        if ($amountXof < $this->minimumXof()) {
            throw new WithdrawalServiceException('withdrawal_below_minimum', 422, 'Le montant est inférieur au minimum autorisé.');
        }

        $idempotencyKey = hash('sha256', $target->id."\0".strtolower($idempotencyInput));
        $phoneLast4 = substr($phone, -4);

        return DB::transaction(function () use ($actor, $target, $amountXof, $idempotencyKey, $operator, $phone, $phoneLast4, $bookedByStaff) {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->first();

            if (! $locked || $locked->status?->value === 'suspended') {
                throw new WithdrawalServiceException('investor_suspended', 409, 'Ce compte ne peut pas faire l’objet d’une demande de retrait.');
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
                'requested_by' => $actor->id,
                'decided_by' => $bookedByStaff ? $actor->id : null,
                'decided_at' => $bookedByStaff ? now() : null,
            ]);

            $this->audit->record(
                $bookedByStaff ? 'withdrawal.booked' : 'withdrawal.requested',
                'withdrawal',
                $withdrawal->public_reference,
                null,
                [
                    'user_id' => $locked->id,
                    'amount_xof' => $amountXof,
                    'destination_country' => $withdrawal->destination_country,
                    'operator' => $operator,
                    'status' => 'requested',
                    'requested_by' => $bookedByStaff ? 'staff' : 'investor',
                    'actor_user_id' => $actor->id,
                ],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($locked, $bookedByStaff ? 'withdrawal.booked' : 'withdrawal.requested', [
                'public_reference' => $withdrawal->public_reference,
                'amount_xof' => $amountXof,
                'status' => 'requested',
            ]);

            return $withdrawal;
        });
    }

    /**
     * Approuve la demande et réserve les fonds du client. La réservation est
     * matérialisée par un transfert du portefeuille vers un compte de retenue
     * système : le solde affiché au client diminue immédiatement.
     */
    public function approve(User $actor, string $publicReference, string $reason): Withdrawal
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 8) {
            throw new WithdrawalServiceException('withdrawal_reason_required', 422, 'Un motif détaillé est obligatoire.');
        }

        return DB::transaction(function () use ($actor, $publicReference, $reason) {
            $withdrawal = $this->lockByReference($publicReference);

            $this->assertTransition($withdrawal, WithdrawalStatus::Approved, 'withdrawal_not_awaiting_approval');

            $owner = User::query()->whereKey($withdrawal->user_id)->lockForUpdate()->first();

            if (! $owner || $owner->status?->value === 'suspended') {
                throw new WithdrawalServiceException('investor_suspended', 409, 'Ce compte ne peut pas recevoir de retrait.');
            }

            $amount = (int) $withdrawal->amount_xof;

            if ($this->walletBalance($owner->id) < $amount) {
                throw new WithdrawalServiceException('withdrawal_insufficient_funds', 409, 'Le solde interne du client ne couvre pas ce retrait.');
            }

            [$fee, $bearer, $net] = $this->feeFor($amount);

            if ($net < 1) {
                throw new WithdrawalServiceException('withdrawal_net_too_low', 422, 'Les frais absorbent la totalité du montant demandé.');
            }

            $this->ledger->post(
                lines: [
                    ['account' => 'wallet_xof', 'owner' => $owner, 'debit' => $amount, 'description' => 'Réservation pour une demande de retrait'],
                    ['account' => self::HOLD_ACCOUNT, 'credit' => $amount, 'description' => 'Fonds retenus pour un retrait'],
                ],
                description: 'Réservation de fonds pour le retrait '.$withdrawal->public_reference,
                sourceType: 'withdrawal',
                sourceId: $withdrawal->id,
                actor: $actor,
                idempotencyKey: 'withdrawal-reserve-'.$withdrawal->public_reference,
            );

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Approved,
                'fee_xof' => $fee,
                'fee_bearer' => $bearer,
                'net_amount_xof' => $net,
                'amount_xaf' => (int) round($net * $this->xofXafRate()),
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'decision_reason' => $reason,
            ])->save();

            $this->audit->record(
                'withdrawal.approved',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => 'requested'],
                ['status' => 'approved', 'fee_xof' => $fee, 'net_amount_xof' => $net, 'reason' => $reason],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($owner, 'withdrawal.approved', [
                'public_reference' => $withdrawal->public_reference,
                'amount_xof' => $net,
                'status' => 'approved',
            ]);

            return $withdrawal->refresh();
        });
    }

    /** Marque la demande comme en cours d'exécution (paiement engagé hors système). */
    public function startExecution(User $actor, string $publicReference): Withdrawal
    {
        return DB::transaction(function () use ($actor, $publicReference) {
            $withdrawal = $this->lockByReference($publicReference);

            $this->assertTransition($withdrawal, WithdrawalStatus::Executing, 'withdrawal_not_ready_for_execution');

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Executing,
                'executed_by' => $actor->id,
                'executed_at' => now(),
            ])->save();

            $this->audit->record(
                'withdrawal.executing',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => 'approved'],
                ['status' => 'executing'],
                $actor->id,
                $actor->role?->value,
            );

            return $withdrawal->refresh();
        });
    }

    /**
     * Enregistre le paiement effectivement constaté au bénéficiaire.
     * L'exécution est manuelle : la référence fournie par le prestataire est
     * la preuve, et aucune sortie n'est simulée.
     */
    public function markPaid(User $actor, string $publicReference, string $providerReference, ?string $paidAt = null): Withdrawal
    {
        $providerReference = trim($providerReference);

        if (mb_strlen($providerReference) < 4) {
            throw new WithdrawalServiceException('withdrawal_reference_required', 422, 'La référence du paiement constaté est obligatoire.');
        }

        return DB::transaction(function () use ($actor, $publicReference, $providerReference, $paidAt) {
            $withdrawal = $this->lockByReference($publicReference);

            $this->assertTransition($withdrawal, WithdrawalStatus::Paid, 'withdrawal_not_ready_for_payment');

            $owner = User::query()->whereKey($withdrawal->user_id)->lockForUpdate()->first();

            if (! $owner) {
                throw new WithdrawalServiceException('investor_not_found', 404, 'Ce compte investisseur est introuvable.');
            }

            $amount = (int) $withdrawal->amount_xof;
            $fee = (int) $withdrawal->fee_xof;
            $net = (int) ($withdrawal->net_amount_xof ?? $amount - $fee);
            $paidOn = $paidAt === null ? now() : Carbon::parse($paidAt);
            $previous = $withdrawal->status;

            $lines = [
                ['account' => self::HOLD_ACCOUNT, 'debit' => $amount, 'description' => 'Sortie des fonds retenus'],
                ['account' => 'cash_xof', 'credit' => $net, 'description' => 'Paiement constaté au bénéficiaire'],
            ];

            if ($fee > 0) {
                $lines[] = ['account' => 'fee_income_xof', 'credit' => $fee, 'description' => 'Frais de retrait'];
            }

            $this->ledger->post(
                lines: $lines,
                description: 'Paiement du retrait '.$withdrawal->public_reference,
                sourceType: 'withdrawal',
                sourceId: $withdrawal->id,
                actor: $actor,
                idempotencyKey: 'withdrawal-payout-'.$withdrawal->public_reference,
            );

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Paid,
                'provider_reference' => $providerReference,
                'paid_at' => $paidOn,
                'executed_by' => $actor->id,
                'executed_at' => now(),
            ])->save();

            $this->audit->record(
                'withdrawal.paid',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => $previous?->value],
                ['status' => 'paid', 'provider_reference' => $providerReference, 'net_amount_xof' => $net],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($owner, 'withdrawal.paid', [
                'public_reference' => $withdrawal->public_reference,
                'amount_xof' => $net,
                'status' => 'paid',
            ]);

            return $withdrawal->refresh();
        });
    }

    /** Constat d'échec du paiement : la retenue est restituée au client. */
    public function markFailed(User $actor, string $publicReference, string $reason): Withdrawal
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 8) {
            throw new WithdrawalServiceException('withdrawal_reason_required', 422, 'Un motif détaillé est obligatoire.');
        }

        return DB::transaction(function () use ($actor, $publicReference, $reason) {
            $withdrawal = $this->lockByReference($publicReference);

            $this->assertTransition($withdrawal, WithdrawalStatus::Failed, 'withdrawal_not_failing');

            $owner = User::query()->whereKey($withdrawal->user_id)->lockForUpdate()->first();

            if ($owner !== null) {
                $amount = (int) $withdrawal->amount_xof;

                $this->ledger->post(
                    lines: [
                        ['account' => self::HOLD_ACCOUNT, 'debit' => $amount, 'description' => 'Restitution des fonds retenus'],
                        ['account' => 'wallet_xof', 'owner' => $owner, 'credit' => $amount, 'description' => 'Fonds restitués après échec du retrait'],
                    ],
                    description: 'Échec du retrait '.$withdrawal->public_reference,
                    sourceType: 'withdrawal',
                    sourceId: $withdrawal->id,
                    actor: $actor,
                    idempotencyKey: 'withdrawal-return-'.$withdrawal->public_reference,
                );
            }

            $previous = $withdrawal->status;

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Failed,
                'failure_reason' => $reason,
                'failed_by' => $actor->id,
                'failed_at' => now(),
            ])->save();

            $this->audit->record(
                'withdrawal.failed',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => $previous?->value],
                ['status' => 'failed', 'reason' => $reason],
                $actor->id,
                $actor->role?->value,
            );

            if ($owner !== null) {
                $this->notifications->queue($owner, 'withdrawal.failed', [
                    'public_reference' => $withdrawal->public_reference,
                    'reason' => $reason,
                    'status' => 'failed',
                ]);
            }

            return $withdrawal->refresh();
        });
    }

    public function reject(User $actor, string $publicReference, string $reason): Withdrawal
    {
        return DB::transaction(function () use ($actor, $publicReference, $reason) {
            $withdrawal = $this->lockByReference($publicReference);

            if ($withdrawal->status !== WithdrawalStatus::Requested) {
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

    /** Clôture comptable d'un retrait payé ou échoué. */
    public function reconcile(User $actor, string $publicReference, string $note): Withdrawal
    {
        $note = trim($note);

        return DB::transaction(function () use ($actor, $publicReference, $note) {
            $withdrawal = $this->lockByReference($publicReference);

            $this->assertTransition($withdrawal, WithdrawalStatus::Reconciled, 'withdrawal_not_reconcilable');

            $previous = $withdrawal->status;

            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Reconciled,
                'reconciled_at' => now(),
                'reconcile_note' => $note === '' ? null : $note,
            ])->save();

            $this->audit->record(
                'withdrawal.reconciled',
                'withdrawal',
                $withdrawal->public_reference,
                ['status' => $previous?->value],
                ['status' => 'reconciled', 'note' => $withdrawal->reconcile_note],
                $actor->id,
                $actor->role?->value,
            );

            return $withdrawal->refresh();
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

        if (preg_match('/^\+[1-9][0-9]{6,14}$/', $phone) !== 1 || substr($phone, -4) !== $last4) {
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

    private function lockByReference(string $publicReference): Withdrawal
    {
        $withdrawal = Withdrawal::query()
            ->where('public_reference', $publicReference)
            ->lockForUpdate()
            ->first();

        if (! $withdrawal) {
            throw new WithdrawalServiceException('withdrawal_not_found', 404, 'Cette demande de retrait est introuvable.');
        }

        return $withdrawal;
    }

    private function assertTransition(Withdrawal $withdrawal, WithdrawalStatus $next, string $code): void
    {
        if (! $withdrawal->status instanceof WithdrawalStatus || ! $withdrawal->status->canTransitionTo($next)) {
            throw new WithdrawalServiceException($code, 409, 'Cette demande n’est pas dans un état permettant cette action.');
        }
    }

    private function walletBalance(int $userId): int
    {
        return (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId)
            ->where('la.account_code', 'wallet_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');
    }

    /**
     * Les frais sont déduits du montant demandé, jamais ajoutés en silence.
     *
     * @return array{0: int, 1: string, 2: int} [frais, porteur, montant net]
     */
    private function feeFor(int $amount): array
    {
        $bearer = $this->settingValue('withdrawal_fee_bearer', (string) config('coris.withdrawals.fee_bearer', 'beneficiary'));

        if (! in_array($bearer, ['platform', 'beneficiary', 'undefined'], true)) {
            $bearer = 'beneficiary';
        }

        $bpsValue = $this->settingValue('withdrawal_fee_bps', (string) config('coris.withdrawals.fee_bps', 0));
        $bps = is_numeric($bpsValue) ? max(0, (int) $bpsValue) : 0;

        $fee = $bearer === 'platform' ? 0 : (int) ceil($amount * $bps / 10_000);
        $fee = min($fee, max(0, $amount - 1));

        return [$fee, $bearer, $amount - $fee];
    }

    private function settingValue(string $key, string $default): string
    {
        $value = DB::table('settings')->where('setting_key', $key)->value('setting_value');

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private function minimumXof(): int
    {
        $value = $this->settingValue('withdrawal_min_xof', (string) config('coris.withdrawals.minimum_xof', 20_000));

        return is_numeric($value) && (int) $value > 0 ? (int) $value : 20_000;
    }

    private function depositsThresholdXof(): int
    {
        $value = $this->settingValue('withdrawal_deposit_cumulative_xof', (string) config('coris.withdrawals.deposits_threshold_xof', 500_000));

        return is_numeric($value) && (int) $value > 0 ? (int) $value : 500_000;
    }

    private function waitingDays(): int
    {
        $value = $this->settingValue('withdrawal_wait_days', (string) config('coris.withdrawals.waiting_days', 230));

        return is_numeric($value) ? max(0, (int) $value) : 230;
    }

    private function xofXafRate(): float
    {
        $value = $this->settingValue('xof_xaf_rate', '1');

        $rate = is_numeric($value) ? (float) $value : 1.0;

        return $rate > 0 ? $rate : 1.0;
    }
}
