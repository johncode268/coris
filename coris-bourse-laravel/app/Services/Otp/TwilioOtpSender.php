<?php

namespace App\Services\Otp;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioOtpSender implements OtpSender
{
    public function __construct(private readonly string $channel) {}

    public function isConfigured(): bool
    {
        return (string) config('services.twilio.account_sid') !== ''
            && (string) config('services.twilio.auth_token') !== ''
            && $this->from() !== '';
    }

    public function send(string $destination, string $code, string $purpose, string $locale = 'fr'): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Le fournisseur SMS/WhatsApp n’est pas configuré.');
        }

        $from = $this->from();
        $to = $this->channel === 'whatsapp' && ! str_starts_with($destination, 'whatsapp:')
            ? 'whatsapp:'.$destination
            : $destination;

        $message = $locale === 'en'
            ? "Your CORIS BOURSE code is {$code}. It expires in 15 minutes."
            : "Votre code CORIS BOURSE est {$code}. Il expire dans 15 minutes.";

        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('services.twilio.account_sid'),
                (string) config('services.twilio.auth_token'),
            )
            ->timeout(10)
            ->post(
                'https://api.twilio.com/2010-04-01/Accounts/'.config('services.twilio.account_sid').'/Messages.json',
                ['From' => $from, 'To' => $to, 'Body' => $message],
            );

        if (! $response->successful()) {
            throw new RuntimeException('L’envoi du code OTP a échoué.');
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
