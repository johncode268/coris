<?php

namespace App\Http\Controllers\Api;

use App\Services\Saspay\SaspayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class StatusController
{
    public function __invoke(): JsonResponse
    {
        $databaseReady = false;

        try {
            DB::connection()->getPdo();
            $databaseReady = true;
        } catch (Throwable) {
            $databaseReady = false;
        }

        return response()->json([
            'project' => 'CORIS BOURSE',
            'mode' => (string) config('coris.environment', 'production'),
            'database_ready' => $databaseReady,
            'payment_provider' => app(SaspayClient::class)->enabled() ? 'ready' : 'disabled',
        ])->header('Cache-Control', 'no-store');
    }
}
