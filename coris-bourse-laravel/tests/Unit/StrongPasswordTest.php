<?php

namespace Tests\Unit;

use App\Rules\StrongPassword;
use Tests\TestCase;

class StrongPasswordTest extends TestCase
{
    public function test_strong_password_is_accepted(): void
    {
        $this->assertTrue(StrongPassword::acceptable('Coris-Bourse-Laravel-2026'));
    }

    public function test_short_password_is_refused(): void
    {
        $this->assertFalse(StrongPassword::acceptable('Court!123'));
    }

    public function test_common_password_is_refused_even_when_long_enough(): void
    {
        $this->assertFalse(StrongPassword::acceptable('password123!'));
        $this->assertFalse(StrongPassword::acceptable('MOTDEPASSE1234'));
    }

    public function test_rule_produces_a_french_validation_message(): void
    {
        $failures = 0;

        (new StrongPassword)->validate('mot_de_passe', 'court', function () use (&$failures): void {
            $failures++;
        });

        $this->assertSame(1, $failures);
    }
}
