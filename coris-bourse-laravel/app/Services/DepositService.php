<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Models\User;
use App\Services\Saspay\SaspayClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dépôts généraux (hors dépôt d'activation).
 *
 * Le fournisseur de paiement reste la seule source de confirmation : une
 * demande créée ici n'est jamais considérée comme réglée. Tant que Saspay
 * n'est pas activé et validé pour le XOF, l'endpoint échoue explicitement.
 */
class DepositService
{
    public function __construct(
        private readonly SaspayClient $client,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly ActivationPaymentService $payments,
    ) {}

    /**
     * @return array{public_reference: string, amount_xof: int, currency: string, status: string, checkout_url: ?string}
     */
    public function startGeneral(User $user, int $amountXof, string $idempotencyInput): array
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyInput)) {
            throw new PaymentServiceException('invalid_deposit_request', 422, 'La clé anti-doublon du dépôt est invalide.');
        }

        [$minimum, $maximum] = $this->bounds();

        if ($amountXof < $minimum || $amountXof > $maximum) {
            throw new PaymentServiceException(
                'deposit_amount_out_of_range',
                422,
                'Le montant doit être compris entre '.number_format($minimum, 0, ',', ' ').' et '.number_format($maximum, 0, ',', ' ').' XOF.',
            );
        }

        if (! $this->client->enabled()) {
            throw new PaymentServiceException('payment_provider_unavailable', 503, 'Le paiement en ligne n’est pas encore activé.');
        }

        $idempotencyKey = hash('sha256', $user->id."\0".strtolower($idempotencyInput));

        $deposit = DB::transaction(function () use ($user, $amountXof, $idempotencyKey) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->status?->value !== 'active') {
                throw new PaymentServiceException('deposit_account_inactive', 403, 'Le compte doit être actif et vérifié pour initier un dépôt.');
            }

            if (! is_string($locked->phone_e164) || preg_match('/^\+[1-9][0-9]{6,14}$/', $locked->phone_e164) !== 1) {
                throw new PaymentServiceException('payment_phone_required', 409, 'Un numéro de téléphone au format international est requis pour le paiement.');
            }

            $existing = Deposit::query()
                ->where('user_id', $locked->id)
                ->where('idempotency_key', $idempotencyKey)
                ->where('purpose', 'general')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ((int) $existing->amount_xof !== $amountXof) {
                    throw new PaymentServiceException('deposit_idempotency_conflict', 409, 'Cette référence a déjà été utilisée pour un autre montant.');
                }

                if (! in_array($existing->status, [DepositStatus::Initiated, DepositStatus::Pending], true)) {
                    throw new PaymentServiceException('deposit_attempt_closed', 409, 'Cette tentative de dépôt est terminée. Réessaie avec une nouvelle demande.');
                }

                return $existing;
            }

            $deposit = Deposit::query()->create([
                'user_id' => $locked->id,
                'public_reference' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'provider' => SaspayClient::PROVIDER,
                'country_code' => $locked->country_code,
                'amount_xof' => $amountXof,
                'currency' => 'XOF',
                'purpose' => 'general',
                'status' => DepositStatus::Initiated,
            ]);

            $this->audit->record(
                'payment.general.reserved',
                'deposit',
                $deposit->public_reference,
                null,
                ['provider' => SaspayClient::PROVIDER, 'amount_xof' => $amountXof, 'currency' => 'XOF', 'status' => 'initiated'],
                $locked->id,
                $locked->role?->value,
            );

            return $deposit;
        });

        if ($deposit->provider_reference !== null && (string) $deposit->checkout_url !== '') {
            return $this->payload($deposit);
        }

        try {
            $created = $this->client->createCheckoutSession($deposit, $user);
        } catch (\Throwable) {
            throw new PaymentServiceException(
                'payment_provider_unavailable',
                503,
                'Le fournisseur de paiement ne répond pas. La tentative peut être relancée sans créer un paiement en double.',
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

            $locked->forceFill([
                'provider_reference' => $created['reference'],
                'checkout_url' => $created['checkout_url'],
                'status' => $locked->status === DepositStatus::Initiated ? $created['status'] : $locked->status,
            ])->save();

            $this->notifications->queue($user, 'deposit.initiated', [
                'public_reference' => $locked->public_reference,
                'amount_xof' => (int) $locked->amount_xof,
                'status' => $locked->status?->value,
            ]);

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

    /** @return array{public_reference: string, amount_xof: int, currency: string, status: string, checkout_url: ?string} */
    public function statusForUser(User $user, string $publicReference): array
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $publicReference)) {
            throw new PaymentServiceException('deposit_not_found', 404, 'La tentative de dépôt est introuvable.');
        }

        $deposit = Deposit::query()
            ->where('public_reference', $publicReference)
            ->where('user_id', $user->id)
            ->where('provider', SaspayClient::PROVIDER)
            ->where('purpose', 'general')
            ->first();

        if (! $deposit) {
            throw new PaymentServiceException('deposit_not_found', 404, 'La tentative de dépôt est introuvable.');
        }

        try {
            $this->refreshFromProvider($deposit);
            $deposit->refresh();
        } catch (PaymentServiceException $error) {
            throw $error;
        } catch (\Throwable) {
            throw new PaymentServiceException('deposit_status_unavailable', 503, 'Le statut du dépôt ne peut pas être vérifié maintenant.');
        }

        return $this->payload($deposit);
    }

    /**
     * Interroge le prestataire pour un dépôt Saspay encore en attente et
     * applique le statut vérifié. Utilisé à la demande du client comme par la
     * tâche de rapprochement. Ne fait rien si le dépôt est déjà terminal.
     */
    public function refreshFromProvider(Deposit $deposit): bool
    {
        if (! in_array($deposit->status, [DepositStatus::Initiated, DepositStatus::Pending], true)) {
            return false;
        }

        if ($deposit->provider !== SaspayClient::PROVIDER || $deposit->provider_reference === null) {
            return false;
        }

        $checkout = $this->client->fetchCheckoutStatus($deposit->provider_reference);
        $transactionId = $checkout['transaction_id'];

        if ($transactionId === null || $transactionId === '') {
            return false;
        }

        $status = $this->client->fetchPaymentStatus($transactionId);

        $this->payments->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: $status['status'],
            transactionId: $status['payment_id'],
            providerReference: $deposit->provider_reference,
            amountXof: $status['amount_xof'],
            currency: $status['currency'],
            eventId: null,
            isWebhook: false,
        );

        return true;
    }

    /** @return array{0: int, 1: int} */
    private function bounds(): array
    {
        $minimum = DB::table('settings')->where('setting_key', 'deposit_min_xof')->value('setting_value');
        $maximum = DB::table('settings')->where('setting_key', 'deposit_max_xof')->value('setting_value');

        $min = is_numeric($minimum) ? (int) $minimum : (int) config('coris.deposits.minimum_xof', 10_000);
        $max = is_numeric($maximum) ? (int) $maximum : (int) config('coris.deposits.maximum_xof', 5_000_000);

        if ($min < 1) {
            $min = (int) config('coris.deposits.minimum_xof', 10_000);
        }

        if ($max < $min) {
            $max = (int) config('coris.deposits.maximum_xof', 5_000_000);
        }

        return [$min, $max];
    }
}
