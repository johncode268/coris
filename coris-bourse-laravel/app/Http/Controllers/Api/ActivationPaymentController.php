<?php

namespace App\Http\Controllers\Api;

use App\Services\ActivationPaymentService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivationPaymentController
{
    use ApiResponds;

    public function __construct(
        private readonly ActivationPaymentService $payments,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('activation-payment-start', (string) $request->user()->id, 5, 900)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Trop de demandes de paiement. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->payments->start($request->user(), $data['idempotency_key']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'payment_request_failed',
                'message' => 'La demande de paiement n’a pas pu être traitée.',
            ], 503);
        }

        return response()->json(['ok' => true] + $result, 201);
    }

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('activation-payment-status', (string) $request->user()->id, 12, 300)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Trop de vérifications de paiement. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->payments->statusForUser($request->user(), $data['reference']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'payment_status_unavailable',
                'message' => 'Le statut du paiement ne peut pas être vérifié maintenant.',
            ], 503);
        }

        return response()->json(['ok' => true] + $result);
    }
}
