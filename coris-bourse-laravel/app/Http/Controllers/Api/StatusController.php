<?php

namespace App\Http\Controllers\Api;

use App\Services\AuditService;
use App\Services\Otp\OtpDispatcher;
use App\Services\Saspay\SaspayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sonde de disponibilité publique.
 *
 * Elle ne divulgue aucun montant, aucune référence ni identifiant client :
 * uniquement des états (`ok`, `degraded`, `down`) et la disponibilité des
 * canaux configurés. Elle reste interrogeable sans authentification pour la
 * supervision externe.
 */
class StatusController
{
    public function __invoke(SaspayClient $saspay, AuditService $audit, OtpDispatcher $otp): JsonResponse
    {
        $components = [
            'database' => $this->databaseCheck(),
            'cache' => $this->cacheCheck(),
            'queue' => $this->queueCheck(),
            'storage' => $this->storageCheck(),
            'audit_chain' => $this->auditCheck($audit),
        ];

        $status = 'ok';

        if (($components['database'] ?? 'down') === 'down' || ($components['audit_chain'] ?? 'down') === 'down') {
            $status = 'down';
        } elseif (in_array('degraded', $components, true) || in_array('down', $components, true)) {
            $status = 'degraded';
        }

        return response()->json([
            'project' => 'CORIS BOURSE',
            'mode' => (string) config('coris.environment', 'production'),
            'status' => $status,
            'database_ready' => $components['database'] === 'ok',
            'payment_provider' => $saspay->enabled() ? 'ready' : 'disabled',
            'components' => $components,
            'channels' => [
                'email' => $this->channelState('email', $otp),
                'sms' => $this->channelState('sms', $otp),
                'whatsapp' => $this->channelState('whatsapp', $otp),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    private function databaseCheck(): string
    {
        try {
            DB::connection()->getPdo();

            return 'ok';
        } catch (Throwable) {
            return 'down';
        }
    }

    private function cacheCheck(): string
    {
        try {
            $key = 'coris:status:'.bin2hex(random_bytes(6));
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok' ? 'ok' : 'degraded';
        } catch (Throwable) {
            return 'down';
        }
    }

    private function queueCheck(): string
    {
        try {
            $default = (string) config('queue.default', 'sync');

            if ($default === 'sync' || $default === 'null') {
                return 'ok';
            }

            if ($default === 'database') {
                DB::table('jobs')->limit(1)->count();
            }

            return 'ok';
        } catch (Throwable) {
            return 'degraded';
        }
    }

    private function storageCheck(): string
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($free === false || $total === false || $total <= 0) {
            return 'degraded';
        }

        $minimum = max(1, (int) config('coris.alerts.storage_min_free_percent', 10));

        return ($free / $total) * 100 >= $minimum ? 'ok' : 'degraded';
    }

    private function auditCheck(AuditService $audit): string
    {
        try {
            return $audit->verifyChain() ? 'ok' : 'down';
        } catch (Throwable) {
            return 'down';
        }
    }

    private function channelState(string $channel, OtpDispatcher $otp): string
    {
        try {
            return $otp->sender($channel) !== null ? 'ready' : 'disabled';
        } catch (Throwable) {
            return 'disabled';
        }
    }
}
