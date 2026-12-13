<?php

namespace App\Http\Controllers\Api;

use App\Services\DepositService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepositController
{
    use ApiResponds;

    public function __construct(
        private readonly DepositService $deposits,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount_xof' => ['required', 'integer', 'min:1', 'max:100000000'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('investor_deposit_start', (string) $request->user()->id, 10, 3600)) {
            return response()->json([
                'error' => 'deposit_rate_limited',
                'message' => 'Trop de demandes de dépôt. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->deposits->startGeneral($request->user(), (int) $data['amount_xof'], $data['idempotency_key']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'deposit_request_failed',
                'message' => 'La demande de dépôt n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Demande de dépôt enregistrée. Le statut ne sera confirmé qu’après vérification serveur auprès du prestataire.',
        ] + $result, 201);
    }

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('investor_deposit_status', (string) $request->user()->id, 30, 300)) {
            return response()->json([
                'error' => 'deposit_rate_limited',
                'message' => 'Trop de vérifications. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->deposits->statusForUser($request->user(), $data['reference']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'deposit_status_unavailable',
                'message' => 'Le statut du dépôt ne peut pas être vérifié maintenant.',
            ], 503);
        }

        return response()->json(['ok' => true] + $result);
    }
}
