<?php

namespace App\Services\Otp;

use App\Contracts\OtpSender;
use App\Mail\OtpCodeMail;
use Illuminate\Support\Facades\Mail;

class MailOtpSender implements OtpSender
{
    public function isConfigured(): bool
    {
        return config('mail.default') !== 'log'
            || ! app()->environment('production');
    }

    public function send(string $destination, string $code, string $purpose, string $locale = 'fr'): void
    {
        Mail::to($destination)->send(new OtpCodeMail($code, $purpose, $locale));
    }
}
