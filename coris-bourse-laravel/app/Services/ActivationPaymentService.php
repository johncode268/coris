<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\LedgerTransaction;
use App\Models\ProviderWebhook;
use App\Models\User;
use App\Services\Saspay\SaspayClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActivationPaymentService
{
    public function __construct(
        private readonly SaspayClient $client,
        private readonly SettingsService $settings,
        private readonly AuditService $audit,
        private readonly LedgerService $ledger,
        private readonly NotificationService $notifications,
    ) {}

    public function providerReady(): bool
    {
        return $this->client->enabled();
    }

    /**
     * @return array{public_reference: string, amount_xof: int, currency: string, status: string, checkout_url: ?string}
     */
    public function start(User $user, string $idempotencyInput): array
    {
        if (! $this->client->enabled()) {
            throw new PaymentServiceException('payment_provider_unavailable', 503, 'Le paiement en ligne n’est pas encore activé.');
        }

        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyInput)) {
            throw new PaymentServiceException('invalid_payment_request', 422, 'La clé anti-doublon doit être un identifiant valide.');
        }

        $idempotencyKey = hash('sha256', $user->id."\0".strtolower($idempotencyInput));
        $amountXof = $this->settings->activationDepositXof();

        $deposit = DB::transaction(function () use ($user, $idempotencyKey, $amountXof) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status?->value, ['created', 'contact_verified', 'activation_pending'], true)) {
                throw new PaymentServiceException('activation_payment_state_invalid', 409, 'Le compte ne peut pas demander le dépôt dans son état actuel.');
            }

            if (! is_string($locked->phone_e164) || preg_match('/^\+[1-9][0-9]{6,14}$/', $locked->phone_e164) !== 1) {
                throw new PaymentServiceException('payment_phone_required', 409, 'Un numéro de téléphone au format international est requis pour le paiement.');
            }

            $alreadyVerified = Deposit::query()
                ->where('user_id', $locked->id)
                ->where('provider', SaspayClient::PROVIDER)
                ->where('purpose', 'activation')
                ->where('status', 'confirmed')
                ->where('amount_xof', SettingsService::ACTIVATION_DEPOSIT_XOF)
                ->where('currency', 'XOF')
                ->whereNotNull('provider_verified_at')
                ->whereColumn('activation_required_xof', 'amount_xof')
                ->whereDoesntHave('kycSubmission')
                ->exists();

            if ($alreadyVerified) {
                throw new PaymentServiceException('activation_deposit_already_confirmed', 409, 'Le dépôt d’activation est déjà confirmé.');
            }

            $existing = Deposit::query()
                ->where('user_id', $locked->id)
                ->where('idempotency_key', $idempotencyKey)
                ->where('purpose', 'activation')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (! in_array($existing->status, [DepositStatus::Initiated, DepositStatus::Pending], true)) {
                    throw new PaymentServiceException('payment_attempt_closed', 409, 'Cette tentative de paiement est terminée. Réessaie avec une nouvelle demande.');
                }

                return $existing;
            }

            $pending = Deposit::query()
                ->where('user_id', $locked->id)
                ->where('purpose', 'activation')
                ->whereIn('status', ['initiated', 'pending'])
                ->lockForUpdate()
                ->exists();

            if ($pending) {
                throw new PaymentServiceException('activation_payment_pending', 409, 'Une tentative de dépôt est déjà en cours. Vérifie son état avant d’en créer une autre.');
            }

            $deposit = Deposit::query()->create([
                'user_id' => $locked->id,
                'public_reference' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'provider' => SaspayClient::PROVIDER,
                'country_code' => $locked->country_code,
                'amount_xof' => $amountXof,
                'activation_required_xof' => $amountXof,
                'currency' => 'XOF',
                'purpose' => 'activation',
                'status' => DepositStatus::Initiated,
            ]);

            $locked->forceFill(['status' => 'activation_pending'])->save();

            $this->audit->record(
                'payment.activation.reserved',
                'deposit',
                $deposit->public_reference,
                null,
                ['provider' => SaspayClient::PROVIDER, 'amount_xof' => $amountXof, 'currency' => 'XOF', 'status' => 'initiated'],
                $locked->id,
                Role::Investor->value,
            );

            return $deposit;
        });

        // Une tentative existante sans URL de paiement (échec réseau lors du
        // premier appel) est reprise avec la même référence de dépôt.
        if ($deposit->provider_reference !== null && (string) $deposit->checkout_url !== '') {
            return $this->payload($deposit);
        }

        try {
            $created = $this->client->createCheckoutSession($deposit, $user);
        } catch (\Throwable) {
            // La réservation et la référence d'ordre restent stables : une
            // nouvelle tentative ne peut pas créer une seconde collecte.
            throw new PaymentServiceException(
                'payment_provider_unavailable',
                503,
                'Le fournisseur de paiement ne répond pas. La tentative peut être relancée sans créer un paiement en double.'
            );
        }

        return DB::transaction(function () use ($deposit, $created, $user) {
            $locked = Deposit::query()
                ->where('public_reference', $deposit->public_reference)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->provider_reference !== null
                && (string) $locked->checkout_url !== ''
                && ! hash_equals($locked->provider_reference, $created['reference'])) {
                throw new PaymentServiceException('payment_reference_conflict', 409, 'La référence fournisseur ne correspond pas à cette tentative.');
            }

            $before = $locked->status?->value;

            $locked->forceFill([
                'provider_reference' => $created['reference'],
                'checkout_url' => $created['checkout_url'],
                'status' => $locked->status === DepositStatus::Initiated ? $created['status'] : $locked->status,
            ])->save();

            $this->audit->record(
                'payment.activation.requested',
                'deposit',
                $locked->public_reference,
                ['status' => $before],
                [
                    'provider' => SaspayClient::PROVIDER,
                    'status' => $locked->status?->value,
                    'amount_xof' => $locked->amount_xof,
                    'checkout_url' => $created['checkout_url'],
                ],
                $user->id,
                Role::Investor->value,
            );

            return $this->payload($locked);
        });
    }

    /**
     * @return array{public_reference: string, amount_xof: int, currency: string, status: string, checkout_url: ?string}
     */
    private function payload(Deposit $deposit): array
    {
        return [
            'public_reference' => $deposit->public_reference,
            'amount_xof' => (int) $deposit->amount_xof,
            'currency' => 'XOF',
            'status' => $deposit->status?->value,
            'checkout_url' => $deposit->checkout_url,
        ];
    }

    /**
     * @return array{public_reference: string, amount_xof: int, currency: string, status: string, checkout_url: ?string}
     */
    public function statusForUser(User $user, string $publicReference): array
    {
        if (! $this->client->enabled()) {
            throw new PaymentServiceException('payment_provider_unavailable', 503, 'Le paiement en ligne n’est pas encore activé.');
        }

        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $publicReference)) {
            throw new PaymentServiceException('payment_not_found', 404, 'La tentative de paiement est introuvable.');
        }

        $deposit = Deposit::query()
            ->where('public_reference', $publicReference)
            ->where('user_id', $user->id)
            ->where('provider', SaspayClient::PROVIDER)
            ->where('purpose', 'activation')
            ->first();

        if (! $deposit) {
            throw new PaymentServiceException('payment_not_found', 404, 'La tentative de paiement est introuvable.');
        }

        if (in_array($deposit->status, [DepositStatus::Initiated, DepositStatus::Pending], true)
            && $deposit->provider_reference !== null) {
            try {
                $checkout = $this->client->fetchCheckoutStatus($deposit->provider_reference);
                $transactionId = $checkout['transaction_id'];

                if ($transactionId === null || $transactionId === '') {
                    return $this->payload($deposit);
                }

                $status = $this->client->fetchPaymentStatus($transactionId);
            } catch (\Throwable) {
                throw new PaymentServiceException('payment_status_unavailable', 503, 'Le statut du paiement ne peut pas être vérifié maintenant.');
            }

            $this->applyVerifiedEvent(
                publicReference: $deposit->public_reference,
                status: $status['status'],
                transactionId: $status['payment_id'],
                providerReference: $deposit->provider_reference,
                amountXof: $status['amount_xof'],
                currency: $status['currency'],
                eventId: null,
                isWebhook: false,
            );

            $deposit->refresh();
        }

        return $this->payload($deposit);
    }

    /**
     * Applique un événement fournisseur déjà vérifié côté serveur.
     *
     * @return array{duplicate: bool, status: string, reason?: string}
     */
    public function applyVerifiedEvent(
        string $publicReference,
        string $status,
        string $transactionId,
        ?string $providerReference = null,
        ?int $amountXof = null,
        ?string $currency = null,
        ?string $eventId = null,
        bool $isWebhook = false,
        ?string $payloadSha256 = null,
    ): array {
        $providerReference ??= $publicReference;

        return DB::transaction(function () use (
            $publicReference, $status, $transactionId, $providerReference,
            $amountXof, $currency, $eventId, $isWebhook, $payloadSha256
        ) {
            if ($isWebhook) {
                if ($eventId === null || $eventId === '') {
                    return ['duplicate' => false, 'status' => 'rejected', 'reason' => 'event_id_missing'];
                }

                $webhook = ProviderWebhook::query()
                    ->where('provider', SaspayClient::PROVIDER)
                    ->where('provider_event_id', $eventId)
                    ->first();

                if ($webhook) {
                    return ['duplicate' => true, 'status' => $webhook->processing_status];
                }

                $webhook = ProviderWebhook::query()->create([
                    'provider' => SaspayClient::PROVIDER,
                    'provider_event_id' => $eventId,
                    'payload_sha256' => $payloadSha256 ?? hash('sha256', $eventId),
                    'signature_valid' => true,
                    'processing_status' => 'verified',
                    'received_at' => now(),
                ]);
            }

            $deposit = Deposit::query()
                ->where('public_reference', $publicReference)
                ->lockForUpdate()
                ->first();

            $rejection = null;

            if (! $deposit) {
                $rejection = 'payment_not_found';
            } elseif ($deposit->provider !== SaspayClient::PROVIDER || ! in_array($deposit->purpose, ['activation', 'general'], true)) {
                $rejection = 'payment_purpose_mismatch';
            } elseif (! hash_equals($deposit->public_reference, $providerReference)
                || ($deposit->provider_reference !== null && ! hash_equals($deposit->provider_reference, $providerReference))) {
                $rejection = 'provider_reference_mismatch';
            } elseif (($currency !== null && strtoupper($currency) !== 'XOF') || $deposit->currency !== 'XOF'
                || ($amountXof !== null && $amountXof !== (int) $deposit->amount_xof)
                || ($deposit->purpose === 'activation' && (
                    (int) $deposit->amount_xof !== SettingsService::ACTIVATION_DEPOSIT_XOF
                    || (int) $deposit->activation_required_xof !== SettingsService::ACTIVATION_DEPOSIT_XOF
                ))) {
                $rejection = 'payment_terms_mismatch';
            } elseif (! in_array($status, ['confirmed', 'failed', 'cancelled', 'refunded'], true)) {
                $rejection = 'provider_status_invalid';
            }

            if ($rejection !== null) {
                if ($isWebhook && isset($webhook)) {
                    $webhook->forceFill(['processing_status' => 'rejected', 'processed_at' => now()])->save();
                }

                $this->audit->record(
                    'payment.provider.event_rejected',
                    'deposit',
                    $publicReference,
                    null,
                    ['provider' => SaspayClient::PROVIDER, 'event_id' => $eventId, 'reason' => $rejection],
                );

                return ['duplicate' => false, 'status' => 'rejected', 'reason' => $rejection];
            }

            if (! in_array($deposit->status, [DepositStatus::Initiated, DepositStatus::Pending], true)) {
                $sameFinal = $deposit->status?->value === $status
                    && ($deposit->provider_transaction_id === null || hash_equals($deposit->provider_transaction_id, $transactionId));

                if ($isWebhook && isset($webhook)) {
                    $webhook->forceFill([
                        'processing_status' => $sameFinal ? 'processed' : 'rejected',
                        'processed_at' => now(),
                    ])->save();
                }

                return ['duplicate' => $sameFinal, 'status' => $deposit->status?->value];
            }

            $before = $deposit->status?->value;
            $confirmedAt = $status === 'confirmed' ? now() : null;

            $deposit->forceFill([
                'provider_reference' => $providerReference,
                'provider_transaction_id' => $transactionId,
                'status' => $status,
                'confirmed_at' => $confirmedAt,
                'provider_verified_at' => $confirmedAt,
            ])->save();

            if ($isWebhook && isset($webhook)) {
                $webhook->forceFill(['processing_status' => 'processed', 'processed_at' => now()])->save();
            }

            $this->audit->record(
                'payment.provider.'.$status,
                'deposit',
                $publicReference,
                ['status' => $before],
                [
                    'status' => $status,
                    'provider' => SaspayClient::PROVIDER,
                    'amount_xof' => (int) $deposit->amount_xof,
                    'currency' => $deposit->currency,
                    'provider_transaction_id' => $transactionId,
                    'event_id' => $eventId,
                ],
            );

            if ($status === 'confirmed') {
                $owner = User::query()->whereKey($deposit->user_id)->first();

                if ($owner !== null) {
                    if ($deposit->purpose === 'activation') {
                        // La recette du gérant est reconnue dès la confirmation
                        // fournisseur, sans attendre l'approbation KYC.
                        $this->recognizeActivationRevenue($deposit, $owner);
                        $this->validateAccountWithActivationDeposit($deposit, $owner);
                    } else {
                        $this->creditGeneralDeposit($deposit, $owner);
                    }

                    $this->notifications->queue($owner, 'deposit.confirmed', [
                        'public_reference' => $deposit->public_reference,
                        'amount_xof' => (int) $deposit->amount_xof,
                        'purpose' => $deposit->purpose,
                        'status' => 'confirmed',
                    ]);
                }
            }

            return ['duplicate' => false, 'status' => $status];
        });
    }

    /**
     * Le dépôt d'activation confirmé devient immédiatement une recette du
     * gérant : débit de la créance fournisseur, crédit de la recette. Aucun
     * crédit au portefeuille client.
     */
    private function recognizeActivationRevenue(Deposit $deposit, User $owner): void
    {
        $idempotencyKey = hash('sha256', 'coris:activation_deposit_revenue:v1:'.$deposit->id);
        $alreadyBooked = LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->exists();

        $this->ledger->post(
            lines: [
                [
                    'account' => 'provider_receivable_xof',
                    'debit' => (int) $deposit->amount_xof,
                    'description' => 'Créance fournisseur du dépôt confirmé',
                ],
                [
                    'account' => 'manager_activation_revenue_xof',
                    'credit' => (int) $deposit->amount_xof,
                    'description' => 'Recette gérant; aucun crédit au portefeuille client',
                ],
            ],
            description: 'Recette du dépôt d’activation confirmé par le prestataire',
            sourceType: 'activation_deposit_revenue',
            sourceId: $deposit->id,
            actor: $owner,
            currency: 'XOF',
            idempotencyKey: $idempotencyKey,
        );

        if (! $alreadyBooked) {
            $this->audit->record(
                'finance.activation_revenue.recognized',
                'deposit',
                $deposit->public_reference,
                null,
                [
                    'amount_xof' => (int) $deposit->amount_xof,
                    'currency' => 'XOF',
                    'client_wallet_credited' => false,
                ],
                $owner->id,
                $owner->role?->value,
            );
        }
    }

    /**
     * Le premier dépôt d'activation confirmé (au montant exact requis) valide
     * le compte de l'investisseur. Le KYC reste possible ensuite, mais il ne
     * conditionne plus l'ouverture de l'espace investisseur.
     */
    private function validateAccountWithActivationDeposit(Deposit $deposit, User $owner): void
    {
        if ($deposit->purpose !== 'activation'
            || $deposit->status?->value !== 'confirmed'
            || (int) $deposit->amount_xof !== SettingsService::ACTIVATION_DEPOSIT_XOF
            || (int) $deposit->activation_required_xof !== SettingsService::ACTIVATION_DEPOSIT_XOF) {
            return;
        }

        $account = Account::query()->where('user_id', $owner->id)->first();

        if ($account?->activated_at !== null) {
            return;
        }

        $before = $owner->status?->value;

        $owner->forceFill(['status' => 'active'])->save();

        Account::query()->updateOrCreate(
            ['user_id' => $owner->id],
            ['status' => 'active', 'activated_at' => now()],
        );

        $this->audit->record(
            'account.validated_by_deposit',
            'user',
            $owner->id,
            ['status' => $before],
            [
                'status' => 'active',
                'amount_xof' => (int) $deposit->amount_xof,
                'deposit_reference' => $deposit->public_reference,
            ],
            $owner->id,
            Role::Investor->value,
        );
    }

    /**
     * Un dépôt général confirmé alimente le portefeuille interne de
     * l'investisseur (crédit du compte `wallet_xof`, contrepartie fournisseur).
     */
    private function creditGeneralDeposit(Deposit $deposit, User $owner): void
    {
        $this->ledger->post(
            lines: [
                [
                    'account' => 'provider_receivable_xof',
                    'debit' => (int) $deposit->amount_xof,
                    'description' => 'Encaissement fournisseur du dépôt général',
                ],
                [
                    'account' => 'wallet_xof',
                    'owner' => $owner,
                    'credit' => (int) $deposit->amount_xof,
                    'description' => 'Crédit du portefeuille après confirmation prestataire',
                ],
            ],
            description: 'Dépôt général confirmé par le prestataire',
            sourceType: 'general_deposit_wallet',
            sourceId: $deposit->id,
            actor: $owner,
            currency: 'XOF',
            idempotencyKey: hash('sha256', 'coris:general_deposit_wallet:v1:'.$deposit->id),
        );

        $this->audit->record(
            'finance.general_deposit.credited',
            'deposit',
            $deposit->public_reference,
            null,
            ['amount_xof' => (int) $deposit->amount_xof, 'currency' => 'XOF'],
            $owner->id,
            $owner->role?->value,
        );
    }
}
