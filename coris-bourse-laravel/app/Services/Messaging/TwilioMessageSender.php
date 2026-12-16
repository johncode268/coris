<?php

namespace App\Services\Messaging;

use App\Contracts\MessageSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Envoi d'un message libre via Twilio (SMS ou WhatsApp). */
class TwilioMessageSender implements MessageSender
{
    public function __construct(private readonly string $channel) {}

    public function isConfigured(): bool
    {
        return (string) config('services.twilio.account_sid') !== ''
            && (string) config('services.twilio.auth_token') !== ''
            && $this->from() !== '';
    }

    public function send(string $destination, string $message, ?string $subject = null): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('provider_not_configured');
        }

        $to = $this->channel === 'whatsapp' && ! str_starts_with($destination, 'whatsapp:')
            ? 'whatsapp:'.$destination
            : $destination;

        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('services.twilio.account_sid'),
                (string) config('services.twilio.auth_token'),
            )
            ->timeout(10)
            ->post(
                'https://api.twilio.com/2010-04-01/Accounts/'.config('services.twilio.account_sid').'/Messages.json',
                ['From' => $this->from(), 'To' => $to, 'Body' => $message],
            );

        if (! $response->successful()) {
            throw new RuntimeException('provider_http_'.$response->status());
        }
    }

    private function from(): string
    {
        if ($this->channel === 'whatsapp') {
            $from = (string) config('services.twilio.whatsapp_from');

            return $from !== '' && ! str_starts_with($from, 'whatsapp:') ? 'whatsapp:'.$from : $from;
        }

        return (string) (config('services.twilio.sms_from') ?: config('services.twilio.messaging_service_sid'));
    }
}
