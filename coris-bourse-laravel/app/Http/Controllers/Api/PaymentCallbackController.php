<?php

namespace App\Http\Controllers\Api;

use App\Models\Deposit;
use App\Services\ActivationPaymentService;
use App\Services\RateLimitService;
use App\Services\Saspay\SaspayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Réception des webhooks Saspay.
 *
 * La signature est vérifiée sur le corps brut (HMAC-SHA256 de
 * `{timestamp}.{body}`). Un événement valide ne suffit jamais : le statut est
 * revérifié auprès de Saspay avant toute écriture comptable.
 */
class PaymentCallbackController
{
    public function __construct(
        private readonly SaspayClient $client,
        private readonly ActivationPaymentService $payments,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function saspay(Request $request): JsonResponse
    {
        if (! $this->client->enabled()) {
            return response()->json([
                'error' => 'payment_provider_unavailable',
                'message' => 'La réception des paiements n’est pas activée.',
            ], 503);
        }

        if (! $this->rateLimit->allow('saspay-callback', 'provider', 300, 60)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Trop de notifications reçues.',
            ], 429);
        }

        $raw = (string) $request->getContent();

        if ($raw === '' || strlen($raw) > 16384) {
            return response()->json([
                'error' => 'invalid_callback',
                'message' => 'La notification du fournisseur est invalide.',
            ], 400);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload) || ! $this->client->verifyWebhookSignature(
            $raw,
            $request->header('X-Webhook-Signature'),
            $request->header('X-Webhook-Timestamp'),
        )) {
            return response()->json([
                'error' => 'callback_verification_failed',
                'message' => 'La signature du fournisseur n’a pas pu être vérifiée.',
            ], 401);
        }

        $event = strtolower((string) ($payload['event'] ?? ''));
        $data = $payload['data'] ?? null;

        if ($event === 'webhook.test') {
            return response()->json(['ok' => true, 'status' => 'test_received']);
        }

        if (! is_array($data) || ! str_starts_with($event, 'transaction.')) {
            // Les événements settlement/wallet ne concernent pas les dépôts
            // clients et sont acquittés sans écriture.
            return response()->json(['ok' => true, 'status' => 'ignored']);
        }

        $transactionId = $this->stringField($data, ['id']);

        if ($transactionId === null || $transactionId === '') {
            return response()->json([
                'error' => 'invalid_callback',
                'message' => 'La notification ne contient pas d’identifiant de transaction.',
            ], 400);
        }

        $depositReference = is_array($data['metadata'] ?? null)
            ? ($data['metadata']['deposit_reference'] ?? null)
            : null;
        $depositByMetadata = is_string($depositReference) && Str::isUuid($depositReference)
            ? Deposit::query()
                ->where('provider', SaspayClient::PROVIDER)
                ->where('public_reference', $depositReference)
                ->first()
            : null;
        $depositByTransaction = Deposit::query()
            ->where('provider', SaspayClient::PROVIDER)
            ->where('provider_transaction_id', $transactionId)
            ->first();

        if ($depositByMetadata !== null
            && $depositByTransaction !== null
            && $depositByMetadata->id !== $depositByTransaction->id) {
            return response()->json([
                'error' => 'callback_reference_mismatch',
                'message' => 'La transaction ne correspond pas au dépôt associé.',
            ], 409);
        }

        $deposit = $depositByMetadata ?? $depositByTransaction;

        if (! $deposit) {
            // Without the checkout metadata or an existing transaction mapping,
            // the payment cannot be safely matched to an internal deposit.
            return response()->json(['ok' => true, 'status' => 'unmatched']);
        }

        try {
            $status = $this->client->fetchPaymentStatus($transactionId);
        } catch (\Throwable) {
            return response()->json([
                'error' => 'callback_verification_failed',
                'message' => 'Le statut de la transaction n’a pas pu être revérifié.',
            ], 503);
        }

        $eventId = hash('sha256', $event.'|'.$transactionId.'|'.$status['status']);

        try {
            $result = $this->payments->applyVerifiedEvent(
                publicReference: $deposit->public_reference,
                status: $status['status'],
                transactionId: $status['payment_id'],
                providerReference: $deposit->provider_reference ?: $deposit->public_reference,
                amountXof: $status['amount_xof'],
                currency: $status['currency'],
                eventId: $eventId,
                isWebhook: true,
                payloadSha256: hash('sha256', $raw),
            );
        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'callback_processing_failed',
                'message' => 'La notification ne peut pas être traitée maintenant.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'duplicate' => (bool) ($result['duplicate'] ?? false),
            'status' => (string) ($result['status'] ?? 'rejected'),
        ]);
    }

    public function saspayPayout(Request $request): JsonResponse
    {
        // Les payouts gérant restent volontairement hors service tant que le
        // circuit de trésorerie, la whitelist IP et les frais B2C ne sont pas
        // validés.
        return response()->json([
            'error' => 'payout_provider_unavailable',
            'message' => 'Les paiements sortants ne sont pas activés.',
        ], 503);
    }

    private function stringField(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && (is_string($payload[$key]) || is_int($payload[$key]))) {
                return (string) $payload[$key];
            }
        }

        return null;
    }
}
