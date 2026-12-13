<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\OtpChallenge;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_otp_is_consumed_once(): void
    {
        $otp = $this->app->make(OtpService::class);
        $user = $this->createUser(['status' => 'created']);
        $destination = $user->email;
        $channel = OtpChannel::Email;
        $purpose = OtpPurpose::ContactVerification;

        $normalized = $otp->normalizeDestination($destination, $channel);
        $destinationHash = $otp->destinationHash($normalized);

        OtpChallenge::query()->create([
            'user_id' => $user->id,
            'destination_hash' => $destinationHash,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => $otp->codeHash($purpose, $channel, $destinationHash, '123456'),
            'expires_at' => now()->addMinutes(15),
            'sent_at' => now(),
        ]);

        $this->assertTrue($otp->verify($user, $destination, $channel, $purpose, '123456'));
        $this->assertFalse($otp->verify($user, $destination, $channel, $purpose, '123456'));
    }

    public function test_wrong_otp_increments_attempts(): void
    {
        $otp = $this->app->make(OtpService::class);
        $user = $this->createUser(['status' => 'created']);
        $destination = $user->email;
        $channel = OtpChannel::Email;
        $purpose = OtpPurpose::ContactVerification;

        $normalized = $otp->normalizeDestination($destination, $channel);
        $destinationHash = $otp->destinationHash($normalized);

        $challenge = OtpChallenge::query()->create([
            'user_id' => $user->id,
            'destination_hash' => $destinationHash,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => $otp->codeHash($purpose, $channel, $destinationHash, '654321'),
            'expires_at' => now()->addMinutes(15),
            'sent_at' => now(),
        ]);

        $this->assertFalse($otp->verify($user, $destination, $channel, $purpose, '111111'));
        $this->assertSame(1, $challenge->refresh()->attempts);
        $this->assertTrue($otp->verify($user, $destination, $channel, $purpose, '654321'));
    }
}
