<?php

namespace App\Services;

use App\Models\RateLimitBucket;
use App\Support\Crypto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * Limiteur de débit persistant (table rate_limit_buckets), compatible avec
 * l'ancien comportement : une clé HMAC, une fenêtre glissante simple par
 * resynchronisation de la date de début.
 */
class RateLimitService
{
    public function allow(
        string $scope,
        string $identifier = '',
        int $max = 10,
        int $windowSeconds = 900,
        bool $includeIp = true,
    ): bool {
        $key = $this->key($scope, $identifier, $includeIp);
        $window = max(1, $windowSeconds);

        return DB::transaction(function () use ($key, $max, $window) {
            RateLimitBucket::query()->insertOrIgnore([
                'bucket_key' => $key,
                'window_started_at' => now(),
                'request_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $bucket = RateLimitBucket::query()->whereKey($key)->lockForUpdate()->firstOrFail();
            $startedAt = $bucket->window_started_at;

            if (! $startedAt || $startedAt->lte(now()->subSeconds($window))) {
                $bucket->forceFill([
                    'window_started_at' => now(),
                    'request_count' => 1,
                    'updated_at' => now(),
                ])->save();

                return $max >= 1;
            }

            $bucket->forceFill([
                'request_count' => $bucket->request_count + 1,
                'updated_at' => now(),
            ])->save();

            return $bucket->request_count <= $max;
        });
    }

    public function key(string $scope, string $identifier = '', bool $includeIp = true): string
    {
        $ip = $includeIp ? (string) Request::ip() : '';

        return hash_hmac('sha256', $scope."\0".$identifier."\0".$ip, Crypto::key());
    }
}
