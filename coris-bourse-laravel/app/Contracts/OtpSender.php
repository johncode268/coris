<?php

namespace App\Contracts;

interface OtpSender
{
    public function isConfigured(): bool;

    public function send(string $destination, string $code, string $purpose, string $locale = 'fr'): void;
}
