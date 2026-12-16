<?php

namespace App\Services\Otp;

use App\Contracts\OtpSender;
use App\Services\Messaging\HttpMessageSender;
use RuntimeException;

/** Adaptateur OTP du fournisseur HTTP générique (SMS / WhatsApp). */
class HttpOtpSender implements OtpSender
{
    private readonly HttpMessageSender $sender;

    public function __construct(private readonly string $channel)
    {
        $this->sender = new HttpMessageSender($channel);
    }

    public function isConfigured(): bool
    {
        return $this->sender->isConfigured();
    }

    public function send(string $destination, string $code, string $purpose, string $locale = 'fr'): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('provider_not_configured');
        }

        $minutes = (int) config('coris.otp.expires_minutes', 15);

        $message = $locale === 'en'
            ? "Your CORIS BOURSE code is {$code}. It expires in {$minutes} minutes."
            : "Votre code CORIS BOURSE est {$code}. Il expire dans {$minutes} minutes.";

        $this->sender->send($destination, $message);
    }
}
