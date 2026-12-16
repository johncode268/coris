<?php

namespace App\Services\Otp;

use App\Contracts\OtpSender;
use InvalidArgumentException;
use RuntimeException;

class OtpDispatcher
{
    public function sender(string $channel): ?OtpSender
    {
        $configured = (string) config("coris.otp.providers.{$channel}", 'unset');

        $sender = match (true) {
            $channel === 'email' && in_array($configured, ['log', 'array'], true) => new LogOtpSender,
            $channel === 'email' && in_array($configured, ['smtp', 'mail', 'resend', 'ses', 'postmark'], true) => new MailOtpSender,
            in_array($channel, ['sms', 'whatsapp'], true) && $configured === 'twilio' => new TwilioOtpSender($channel),
            in_array($channel, ['sms', 'whatsapp'], true) && $configured === 'http' => new HttpOtpSender($channel),
            default => null,
        };

        if ($sender === null || ! $sender->isConfigured()) {
            return null;
        }

        return $sender;
    }

    public function send(string $channel, string $destination, string $code, string $purpose, string $locale = 'fr'): void
    {
        if (! in_array($channel, ['email', 'sms', 'whatsapp'], true)) {
            throw new InvalidArgumentException('Canal OTP inconnu.');
        }

        $sender = $this->sender($channel);

        if (! $sender) {
            throw new RuntimeException('Aucun adaptateur OTP configuré pour ce canal.');
        }

        $sender->send($destination, $code, $purpose, $locale);
    }
}
