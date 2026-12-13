<?php

namespace App\Services\Otp;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Adaptateur de développement : n'envoie rien, écrit le code dans le journal.
 * Refusé en production par OtpDispatcher.
 */
class LogOtpSender implements OtpSender
{
    public function isConfigured(): bool
    {
        return ! app()->environment('production');
    }

    public function send(string $destination, string $code, string $purpose, string $locale = 'fr'): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le fournisseur OTP de développement est interdit en production.');
        }

        Log::info('coris.otp.dev', [
            'destination' => $destination,
            'purpose' => $purpose,
            'code' => $code,
        ]);
    }
}
