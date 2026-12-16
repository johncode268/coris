<?php

namespace App\Services;

use App\Enums\KycStatus;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Remboursement du dépôt d'activation.
 *
 * L'opération n'est possible que si elle est explicitement activée par
 * configuration. Elle est réservée au super-administrateur, exige la preuve du
 * paiement sortant et ne peut jamais porter sur un dossier KYC approuvé.
 */
class ActivationRefundService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly LedgerService $ledger,
        private readonly NotificationService $notifications,
    ) {}

    public function refund(
        User $actor,
        string $publicReference,
        string $providerReference,
        string $reason,
        ?string $refundedAt = null,
    ): Deposit {
        if (! (bool) config('coris.activation.refund_enabled', false)) {
            throw new ActivationRefundException(
                'activation_refund_disabled',
                503,
                'Le remboursement du dépôt d’activation n’est pas activé sur cet environnement.',
            );
        }

        $reason = trim($reason);
        $providerReference = trim($providerReference);

        if (mb_strlen($reason) < 8) {
            throw new ActivationRefundException('refund_reason_required', 422, 'Un motif détaillé est obligatoire.');
        }

        if (mb_strlen($providerReference) < 4) {
            throw new ActivationRefundException('refund_reference_required', 422, 'La référence du paiement sortant est obligatoire.');
        }

        return DB::transaction(function () use ($actor, $publicReference, $providerReference, $reason, $refundedAt) {
            $deposit = Deposit::query()
                ->where('public_reference', $publicReference)
                ->lockForUpdate()
                ->first();

            if (! $deposit) {
                throw new ActivationRefundException('deposit_not_found', 404, 'Ce dépôt est introuvable.');
            }

            if ($deposit->purpose !== 'activation') {
                throw new ActivationRefundException('refund_not_applicable', 422, 'Seul un dépôt d’activation peut être remboursé par cette opération.');
            }

            if ($deposit->status?->value !== 'confirmed') {
                throw new ActivationRefundException('deposit_not_refundable', 409, 'Seul un dépôt confirmé et non déjà remboursé peut être remboursé.');
            }

            $kyc = KycSubmission::query()
                ->where('activation_deposit_id', $deposit->id)
                ->first();

            if ($kyc !== null && $kyc->status === KycStatus::Approved) {
                throw new ActivationRefundException('refund_after_kyc_approval', 409, 'Un dépôt rattaché à un dossier KYC approuvé ne peut pas être remboursé.');
            }

            $amount = (int) $deposit->amount_xof;

            if ($amount < 1) {
                throw new ActivationRefundException('refund_invalid_amount', 422, 'Le montant du dépôt est invalide.');
            }

            $refundedOn = $refundedAt === null ? now() : Carbon::parse($refundedAt);

            $transaction = $this->ledger->post(
                lines: [
                    [
                        'account' => 'manager_activation_revenue_xof',
                        'debit' => $amount,
                        'description' => 'Reprise de la recette d’activation remboursée',
                    ],
                    [
                        'account' => 'cash_xof',
                        'credit' => $amount,
                        'description' => 'Paiement sortant du remboursement d’activation',
                    ],
                ],
                description: 'Remboursement du dépôt d’activation '.$deposit->public_reference,
                sourceType: 'deposit',
                sourceId: $deposit->id,
                actor: $actor,
                idempotencyKey: 'activation-refund-'.$deposit->public_reference,
            );

            $deposit->forceFill([
                'status' => 'refunded',
                'refunded_by' => $actor->id,
                'refunded_at' => $refundedOn,
                'refund_reference' => $providerReference,
                'refund_reason' => $reason,
            ])->save();

            $this->audit->record(
                'activation.refunded',
                'deposit',
                $deposit->public_reference,
                ['status' => 'confirmed'],
                [
                    'status' => 'refunded',
                    'amount_xof' => $amount,
                    'provider_reference' => $providerReference,
                    'reason' => $reason,
                    'ledger_transaction_id' => $transaction->id,
                ],
                $actor->id,
                $actor->role?->value,
            );

            $owner = User::query()->whereKey($deposit->user_id)->first();

            if ($owner !== null) {
                $this->notifications->queue($owner, 'activation.refunded', [
                    'public_reference' => $deposit->public_reference,
                    'amount_xof' => $amount,
                    'reason' => $reason,
                ]);
            }

            return $deposit->refresh();
        });
    }
}
