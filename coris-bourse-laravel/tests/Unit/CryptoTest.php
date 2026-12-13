<?php

namespace Tests\Unit;

use App\Support\Crypto;
use Tests\TestCase;

class CryptoTest extends TestCase
{
    public function test_kyc_document_payload_round_trips(): void
    {
        $plaintext = "%PDF-1.4\nContenu de test confidentiel\n";

        $encrypted = Crypto::encrypt($plaintext);

        $this->assertNotSame($plaintext, $encrypted);
        $this->assertSame($plaintext, Crypto::decrypt($encrypted));
    }

    public function test_withdrawal_destination_round_trips(): void
    {
        $phone = '+237691234567';

        $encrypted = Crypto::encryptWithdrawalDestination($phone);

        $this->assertNotSame($phone, $encrypted);
        $this->assertSame($phone, Crypto::decryptWithdrawalDestination($encrypted));
    }

    public function test_withdrawal_fingerprint_is_stable(): void
    {
        $first = Crypto::withdrawalFingerprint('12', 80000, 'MTN', '+237691234567');
        $second = Crypto::withdrawalFingerprint('12', 80000, 'MTN', '+237691234567');

        $this->assertSame($first, $second);
        $this->assertSame(64, strlen($first));
    }
}
