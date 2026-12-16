<?php

namespace App\Services\Messaging;

use App\Contracts\MessageSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fournisseur HTTP générique pour SMS / WhatsApp.
 *
 * Le gabarit `{to}` / `{message}` et l'URL sont fournis par l'environnement ;
 * aucun schéma propriétaire n'est présumé. Si le gabarit est un objet JSON, il
 * est envoyé tel quel après substitution ; sinon le corps est transmis brut.
 * Seuls les codes de succès configurés sont acceptés.
 */
class HttpMessageSender implements MessageSender
{
    public function __construct(private readonly string $channel) {}

    public function isConfigured(): bool
    {
        return $this->url() !== '' && $this->validUrl($this->url()) && $this->template() !== '';
    }

    public function send(string $destination, string $message, ?string $subject = null): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('provider_not_configured');
        }

        $body = str_replace(
            ['{to}', '{message}', '{channel}'],
            [$destination, $message, $this->channel],
            $this->template(),
        );

        $request = Http::timeout(max(1, (int) config('coris.messaging.timeout_seconds', 15)));

        $token = trim((string) config("coris.messaging.{$this->channel}.token", ''));

        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $headers = (array) config("coris.messaging.{$this->channel}.headers", []);

        if ($headers !== []) {
            $request = $request->withHeaders($headers);
        }

        $payload = json_decode($body, true);

        $response = is_array($payload)
            ? $request->asJson()->post($this->url(), $payload)
            : $request->withBody($body, 'text/plain; charset=utf-8')->send($this->method(), $this->url());

        $accepted = array_map('intval', (array) config('coris.messaging.success_codes', [200, 201, 202, 204]));

        if (! in_array($response->status(), $accepted, true)) {
            throw new RuntimeException('provider_http_'.$response->status());
        }
    }

    private function url(): string
    {
        return trim((string) config("coris.messaging.{$this->channel}.url", ''));
    }

    private function method(): string
    {
        $method = strtoupper(trim((string) config("coris.messaging.{$this->channel}.method", 'POST')));

        return in_array($method, ['POST', 'PUT', 'PATCH'], true) ? $method : 'POST';
    }

    private function template(): string
    {
        return trim((string) config("coris.messaging.{$this->channel}.body", ''));
    }

    private function validUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && isset($parts['host']);
    }
}
