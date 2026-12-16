<?php

namespace App\Services\Broker;

use App\Contracts\OrderTransmitter;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Connecteur HTTP générique.
 *
 * Aucun schéma métier n'est présumé : la requête porte les champs de l'ordre,
 * la réponse doit exposer une référence (`reference`, `id` ou `broker_reference`).
 * La signature HMAC-SHA256 couvre `{timestamp}.{corps}` et reste optionnelle
 * si aucun secret n'est configuré.
 */
class HttpOrderTransmitter implements OrderTransmitter
{
    public function isEnabled(): bool
    {
        return (bool) config('coris.broker.enabled', false)
            && $this->baseUrl() !== ''
            && $this->validUrl($this->baseUrl());
    }

    public function transmit(Order $order): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('broker_disabled');
        }

        $payload = [
            'reference' => $order->public_reference,
            'symbol' => strtoupper((string) $order->instrument?->symbol),
            'side' => $order->side?->value,
            'order_type' => $order->order_type?->value,
            'quantity' => (int) $order->quantity,
            'limit_price_xof' => $order->limit_price_xof === null ? null : (int) $order->limit_price_xof,
            'reference_price_xof' => (int) $order->reference_price_xof,
            'currency' => 'XOF',
            'created_at' => $order->created_at?->toIso8601String(),
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $url = rtrim($this->baseUrl(), '/').'/'.ltrim((string) config('coris.broker.submit_path', '/orders'), '/');

        if (! $this->validUrl($url)) {
            throw new RuntimeException('broker_url_invalid');
        }

        $request = Http::acceptJson()
            ->asJson()
            ->timeout(max(1, (int) config('coris.broker.timeout_seconds', 15)))
            ->withHeaders(['Idempotency-Key' => (string) $order->public_reference]);

        $apiKey = (string) config('coris.broker.api_key');

        if ($apiKey !== '') {
            $request = $request->withToken($apiKey);
        }

        $secret = (string) config('coris.broker.hmac_secret');

        if ($secret !== '') {
            $timestamp = (string) time();
            $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

            $request = $request->withHeaders([
                'X-Coris-Timestamp' => $timestamp,
                'X-Coris-Signature' => $signature,
            ]);
        }

        $response = $request->withBody($body, 'application/json')->post($url);

        if (! $response->successful()) {
            throw new RuntimeException('broker_http_'.$response->status());
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('broker_response_invalid');
        }

        $container = isset($data['data']) && is_array($data['data']) ? $data['data'] : $data;

        foreach (['reference', 'id', 'broker_reference'] as $key) {
            if (isset($container[$key]) && is_scalar($container[$key]) && (string) $container[$key] !== '') {
                return ['reference' => (string) $container[$key], 'raw' => $data];
            }
        }

        throw new RuntimeException('broker_reference_missing');
    }

    private function baseUrl(): string
    {
        return trim((string) config('coris.broker.base_url'));
    }

    private function validUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && isset($parts['host']);
    }
}
