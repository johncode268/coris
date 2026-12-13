<?php

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Crypto;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OtpService
{
    public function __construct(
        private readonly Otp\OtpDispatcher $dispatcher,
        private readonly AuditService $audit,
    ) {}

    public function isAvailable(OtpChannel $channel): bool
    {
        return $this->dispatcher->sender($channel->value) !== null;
    }

    public function issue(
        ?User $user,
        string $destination,
        OtpChannel $channel,
        OtpPurpose $purpose,
        string $locale = 'fr',
    ): OtpChallenge {
        $destination = $this->normalizeDestination($destination, $channel);
        $destinationHash = $this->destinationHash($destination);
        $code = str_pad((string) random_int(0, 999999), (int) config('coris.otp.code_length', 6), '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes((int) config('coris.otp.expires_minutes', 15));

        $challenge = DB::transaction(function () use ($user, $destinationHash, $channel, $purpose, $code, $expiresAt) {
            OtpChallenge::query()
                ->where('destination_hash', $destinationHash)
                ->where('channel', $channel->value)
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return OtpChallenge::query()->create([
                'user_id' => $user?->id,
                'destination_hash' => $destinationHash,
                'channel' => $channel,
                'purpose' => $purpose,
                'code_hash' => $this->codeHash($purpose, $channel, $destinationHash, $code),
                'ip_hash' => $this->ipHash(),
                'expires_at' => $expiresAt,
                'sent_at' => now(),
            ]);
        });

        try {
            $this->dispatcher->send($channel->value, $destination, $code, $purpose->value, $locale);
        } catch (RuntimeException $error) {
            $challenge->forceFill(['consumed_at' => now()])->save();

            throw $error;
        }

        $this->audit->record(
            'auth.otp.issued',
            'otp_challenge',
            $challenge->id,
            null,
            ['channel' => $channel->value, 'purpose' => $purpose->value],
            $user?->id,
            $user?->role?->value,
        );

        return $challenge;
    }

    public function verify(
        ?User $user,
        string $destination,
        OtpChannel $channel,
        OtpPurpose $purpose,
        string $code,
    ): bool {
        $destination = $this->normalizeDestination($destination, $channel);
        $destinationHash = $this->destinationHash($destination);

        if (preg_match('/^[0-9]{6}$/', $code) !== 1) {
            return false;
        }

        return DB::transaction(function () use ($user, $destinationHash, $channel, $purpose, $code) {
            $challenge = OtpChallenge::query()
                ->where(function ($query) use ($user) {
                    $user ? $query->where('user_id', $user->id) : $query->whereNull('user_id');
                })
                ->where('destination_hash', $destinationHash)
                ->where('channel', $channel->value)
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $challenge || $challenge->attempts >= (int) config('coris.otp.max_attempts', 10)) {
                return false;
            }

            $expected = $this->codeHash($purpose, $channel, $destinationHash, $code);

            if (hash_equals($challenge->code_hash, $expected)) {
                $challenge->forceFill(['consumed_at' => now()])->save();

                return true;
            }

            $challenge->forceFill(['attempts' => $challenge->attempts + 1])->save();

            $this->audit->record(
                'auth.otp.verification_failed',
                'otp_challenge',
                $challenge->id,
                null,
                ['attempts' => $challenge->attempts],
                $user?->id,
                $user?->role?->value,
            );

            return false;
        });
    }

    public function destinationHash(string $destination): string
    {
        return Crypto::hmac($destination);
    }

    public function codeHash(OtpPurpose $purpose, OtpChannel $channel, string $destinationHash, string $code): string
    {
        return hash_hmac(
            'sha256',
            $purpose->value."\0".$channel->value."\0".$destinationHash."\0".$code,
            Crypto::key(),
        );
    }

    public function normalizeDestination(string $destination, OtpChannel $channel): string
    {
        return $channel === OtpChannel::Email
            ? mb_strtolower(trim($destination))
            : trim($destination);
    }

    private function ipHash(): ?string
    {
        $ip = request()->ip();

        if (! $ip) {
            return null;
        }

        $packed = @inet_pton($ip);

        return $packed === false ? null : hash_hmac('sha256', $packed, Crypto::key());
    }
}
