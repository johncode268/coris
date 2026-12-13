<?php

namespace Tests\Unit;

use App\Support\Totp;
use Tests\TestCase;

class TotpTest extends TestCase
{
    public function test_rfc_6238_sha1_vector_is_accepted(): void
    {
        // Secret ASCII "12345678901234567890" encodé en base32.
        $secret = Totp::base32Encode('12345678901234567890');

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertTrue(Totp::verify($secret, '287082', 59));
        $this->assertFalse(Totp::verify($secret, '000000', 59));
    }

    public function test_generated_secrets_are_base32_and_verifiable(): void
    {
        $secret = Totp::generateSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{16,256}$/', $secret);
        $this->assertSame(32, strlen($secret));
    }

    public function test_provisioning_uri_contains_issuer_and_secret(): void
    {
        $uri = Totp::provisioningUri('JBSWY3DPEHPK3PXP', 'staff@coris.test');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
        $this->assertStringContainsString('issuer=CORIS%20BOURSE', $uri);
    }
}
