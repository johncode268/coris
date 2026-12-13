<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    /** @var list<string> */
    private const COMMON = [
        'password123!', 'password123', 'passwordpassword', 'azerty123456', 'azertyuiop123',
        'qwerty123456', 'qwertyuiop123', '123456789012', '1234567890123', '111111111111',
        '000000000000', 'motdepasse123', 'motdepasse1234', 'bienvenue123', 'soleilsoleil',
        'iloveyou12345', 'letmein123456', 'admin12345678', 'welcome123456', 'corisbourse123',
    ];

    public static function acceptable(string $password): bool
    {
        $length = strlen($password);

        if ($length < 12 || $length > 128) {
            return false;
        }

        return ! in_array(strtolower(trim($password)), self::COMMON, true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::acceptable($value)) {
            $fail('Le mot de passe doit contenir 12 à 128 caractères et ne pas être courant.');
        }
    }
}
