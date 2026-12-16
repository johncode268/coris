<?php

namespace App\Services;

class SettingsService
{
    public const ACTIVATION_DEPOSIT_XOF = 100_000;

    public function activationDepositXof(): int
    {
        return self::ACTIVATION_DEPOSIT_XOF;
    }
}
