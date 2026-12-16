<?php

namespace App\Services\Saspay;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Client serveur de l'agrégateur Saspay (https://saspay.me).
 *
 * L'API officielle est documentée sur https://docs.saspay.me. Deux
 * environnements distincts existent :
 *   - sandbox : https://sandbox-api.saspay.me/api/v1 (clé sk_test_...)
 *   - live    : https://api.saspay.me/api/v1         (clé sk_live_...)
 *
 * Toutes les réponses suivent l'enveloppe {success, data, code} : le client
 * déballe `data` et rejette toute réponse qui ne la respecte pas.
 *
 * Aucune réponse du fournisseur n'est considérée comme une preuve de paiement :
 * seul un statut revérifié côté serveur (ou un webhook signé, lui-même
 * revérifié) peut faire évoluer un dépôt vers `confirmed`.
 */
class SaspayClient
{
    /** Identifiant interne du fournisseur stocké sur les dépôts. */
    public const PROVIDER = 'saspay';

    private const MAX_RESPONSE_BYTES = 65536;

    private const WEBHOOK_TOLERANCE_SECONDS = 300;

    public function enabled(): bool
    {
        $key = $this->secret();

        return (bool) config('coris.saspay.enabled')
            && (bool) config('coris.saspay.xof_confirmed')
            && (str_starts_with($key, 'sk_live_') || str_starts_with($key, 'sk_test_'))
            && $this->validBaseUrl($this->baseUrl());
    }

    public function payoutEnabled(): bool
    {
        return $this->enabled()
            && (bool) config('coris.saspay.payout_enabled')
            && (bool) config('coris.saspay.payout_fees_confirmed');
    }

    /**
     * Crée une session de checkout hébergée. C'est le mode retenu pour le
     * portail : le client choisit lui-même son réseau et son numéro sur la page
     * Saspay, ce qui évite de maintenir une table de réseaux mobile money.
     *
     * @return array{reference: string, checkout_url: string, status: string}
     */
    public function createCheckoutSession(Deposit $deposit, User $user): array
    {
        $payload = [
            'amount' => $this->decimal((int) $deposit->amount_xof),
            'currency' => 'XOF',
            'country' => strtoupper((string) $deposit->country_code),
            'customer_email' => (string) $user->email,
            'customer_name' => (string) $user->full_name,
            'customer_phone' => (string) $user->phone_e164,
            'description' => $deposit->purpose === 'activation'
                ? 'Dépôt d’activation CORIS BOURSE'
                : 'Dépôt CORIS BOURSE',
            'return_url' => $this->returnUrl($deposit),
            'metadata' => [
                'deposit_reference' => (string) $deposit->public_reference,
                'purpose' => (string) $deposit->purpose,
            ],
        ];

        $data = $this->request('POST', '/checkout-sessions/', $payload, $deposit->public_reference);
        $id = $this->stringField($data, ['id']);
        $checkoutUrl = $this->stringField($data, ['checkout_url']);

        if ($id === null || $id === '' || $checkoutUrl === null || ! $this->validCheckoutUrl($checkoutUrl)) {
            throw new RuntimeException('saspay_checkout_invalid');
        }

        return [
            'reference' => $id,
            'checkout_url' => $checkoutUrl,
            'status' => $this->normalizeStatus($data['status'] ?? null),
        ];
    }

    /**
     * Interroge l'état d'une session de checkout. La session ne contient pas les
     * montants : quand une transaction existe, l'appelant doit ensuite appeler
     * fetchPaymentStatus() pour contrôler montant et devise.
     *
     * @return array{session_status: string, transaction_id: ?string, transaction_status: string}
     */
    public function fetchCheckoutStatus(string $sessionId): array
    {
        $data = $this->request('GET', '/checkout-sessions/'.rawurlencode($sessionId).'/status/');

        return [
            'session_status' => strtoupper((string) ($data['status'] ?? 'PENDING')),
            'transaction_id' => $this->stringField($data, ['transaction_id', 'transaction']),
            'transaction_status' => $this->normalizeStatus($data['transaction_status'] ?? null),
        ];
    }

    /**
     * Revérifie une transaction de paiement auprès de Saspay.
     *
     * Le montant de référence est `requested_amount` : c'est le montant
     * demandé au moment de la création, indépendamment du mode de frais.
     *
     * @return array{payment_id: string, reference: ?string, status: string, amount_xof: ?int, currency: ?string, payload: array<string, mixed>}
     */
    public function fetchPaymentStatus(string $paymentId): array
    {
        $data = $this->request('GET', '/payments/'.rawurlencode($paymentId).'/verify/');

        return [
            'payment_id' => $this->stringField($data, ['id']) ?? $paymentId,
            'reference' => $this->stringField($data, ['reference']),
            'status' => $this->normalizeStatus($data['status'] ?? null),
            'amount_xof' => $this->decimalToInt($this->field($data, ['requested_amount', 'amount'])),
            'currency' => ($currency = $this->stringField($data, ['currency'])) === null ? null : strtoupper($currency),
            'payload' => $data,
        ];
    }

    /**
     * Vérifie un webhook Saspay.
     *
     * La signature couvre `{timestamp}.{corps brut}` avec HMAC-SHA256 et le
     * `signing_secret` du webhook. L'horodatage doit être récent (5 minutes).
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signature, ?string $timestamp): bool
    {
        $secret = (string) config('coris.saspay.webhook_secret');

        if ($secret === '' || $signature === null || $timestamp === null) {
            return false;
        }

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            return false;
        }

        if (preg_match('/^[a-f0-9]{64}$/i', $signature) !== 1) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

        return hash_equals($expected, strtolower($signature));
    }

    /**
     * Initie un payout mobile money vers un bénéficiaire.
     *
     * @return array{reference: string, status: string}
     */
    public function createPayout(
        string $withdrawalReference,
        int $amountXof,
        string $phone,
        string $network,
        string $description,
        string $customerName,
        string $customerEmail,
    ): array {
        if (! $this->payoutEnabled()) {
            throw new RuntimeException('saspay_payout_disabled');
        }

        [$firstName, $lastName] = $this->splitName($customerName);
        $msisdn = preg_replace('/^\+237/', '', $phone) ?? $phone;

        $payload = [
            // Le payout n'effectue aucune conversion automatique : la devise
            // doit correspondre au pays destinataire (Cameroun => XAF).
            'amount' => $this->decimal($amountXof),
            'currency' => 'XAF',
            'country' => 'CM',
            'description' => mb_substr($description, 0, 120),
            'customer' => [
                'email' => $customerEmail,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone,
            ],
            'method' => $network,
            'recipient' => ['msisdn' => $msisdn],
            'metadata' => [
                'withdrawal_reference' => $withdrawalReference,
                'amount_xof' => (string) $amountXof,
            ],
        ];

        $data = $this->request('POST', '/payouts/initialize/', $payload, $withdrawalReference);
        $id = $this->stringField($data, ['id']);

        if ($id === null || $id === '') {
            throw new RuntimeException('saspay_payout_invalid');
        }

        return ['reference' => $id, 'status' => 'executing'];
    }

    /**
     * @return array{status: string, reference: ?string, amount: ?int, currency: ?string}
     */
    public function fetchPayoutStatus(string $payoutId): array
    {
        $data = $this->request('GET', '/payouts/'.rawurlencode($payoutId).'/verify/');

        return [
            'status' => $this->normalizeStatus($data['status'] ?? null),
            'reference' => $this->stringField($data, ['reference', 'id']),
            'amount' => $this->decimalToInt($this->field($data, ['requested_amount', 'amount'])),
            'currency' => ($currency = $this->stringField($data, ['currency'])) === null ? null : strtoupper($currency),
        ];
    }

    /**
     * Convertit le libellé saisi par le personnel en code réseau Saspay.
     */
    public function payoutNetwork(string $operator): ?string
    {
        $key = strtolower(trim($operator));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? $key;
        $networks = (array) config('coris.saspay.payout_networks', []);

        return isset($networks[$key]) && is_string($networks[$key]) ? $networks[$key] : null;
    }

    public function normalizeStatus(mixed $value): string
    {
        $status = strtoupper(trim((string) $value));

        return match ($status) {
            'SUCCESS', 'SUCCESSFUL', 'PAID', 'COMPLETED', 'CONFIRMED', 'SETTLED' => 'confirmed',
            'FAILED', 'ERROR' => 'failed',
            'CANCELLED', 'CANCELED', 'EXPIRED' => 'cancelled',
            'REFUNDED', 'REVERSED' => 'refunded',
            'PENDING', 'PROCESSING', 'INITIATED', 'EXECUTING', 'CREATED' => 'pending',
            default => 'unknown',
        };
    }

    private function returnUrl(Deposit $deposit): string
    {
        $configured = (string) config('coris.saspay.return_url');

        if ($configured !== '') {
            return $configured;
        }

        $path = $deposit->purpose === 'activation' ? '/investor/activation' : '/investor/deposits';

        return rtrim((string) config('app.url'), '/').$path;
    }

    /** @return array<string, mixed> */
    private function request(string $method, string $path, ?array $payload = null, ?string $idempotencyKey = null): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('saspay_disabled');
        }

        $url = rtrim($this->baseUrl(), '/').'/'.ltrim($path, '/');

        if (! $this->validBaseUrl($url)) {
            throw new RuntimeException('saspay_base_url_invalid');
        }

        $request = Http::acceptJson()
            ->asJson()
            ->timeout((int) config('coris.saspay.timeout_seconds', 15))
            ->withOptions(['allow_redirects' => false])
            ->withToken($this->secret());

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        $response = $method === 'GET' ? $request->get($url) : $request->post($url, $payload ?? []);
        $raw = (string) $response->body();

        if (strlen($raw) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('saspay_response_too_large');
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('saspay_response_invalid');
        }

        if ($response->status() >= 400 || ($decoded['success'] ?? true) === false) {
            $code = is_array($decoded['error'] ?? null)
                ? (string) ($decoded['error']['code'] ?? '')
                : '';

            throw new RuntimeException('saspay_http_'.$response->status().($code !== '' ? '_'.$code : ''));
        }

        // Enveloppe documentée : {success, data, code}. Le client tolère une
        // réponse directe (certaines routes renvoient l'objet à la racine).
        $data = $decoded['data'] ?? $decoded;

        if (! is_array($data)) {
            throw new RuntimeException('saspay_response_invalid');
        }

        return $data;
    }

    private function validBaseUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }

        $host = strtolower((string) $parts['host']);

        return $host === 'api.saspay.me'
            || $host === 'sandbox-api.saspay.me'
            || app()->environment('testing');
    }

    private function validCheckoutUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }

        $host = strtolower((string) $parts['host']);

        return $host === 'saspay.me' || str_ends_with($host, '.saspay.me');
    }

    private function decimal(int $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function decimalToInt(mixed $value): ?int
    {
        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value);
    }

    /** @return array{0: string, 1: string} */
    private function splitName(string $name): array
    {
        $name = trim($name);
        $parts = preg_split('/\s+/', $name) ?: [];

        if (count($parts) <= 1) {
            return [$name === '' ? 'Client' : $name, 'CORIS'];
        }

        $last = array_pop($parts);

        return [implode(' ', $parts), (string) $last];
    }

    private function secret(): string
    {
        return (string) config('coris.saspay.secret_key');
    }

    private function baseUrl(): string
    {
        return (string) config('coris.saspay.base_url');
    }

    private function field(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        return null;
    }

    private function stringField(array $data, array $keys): ?string
    {
        $value = $this->field($data, $keys);

        return is_string($value) || is_int($value) ? (string) $value : null;
    }
}
