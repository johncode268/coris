<?php

namespace App\Http\Controllers\Api;

use App\Services\ActivationRefundService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Remboursement d'un dépôt d'activation. Réservé au super-administrateur :
 * l'opération reprend une recette déjà comptabilisée.
 */
class ActivationRefundController
{
    use ApiResponds;

    public function __construct(
        private readonly ActivationRefundService $refunds,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function refund(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'provider_reference' => ['required', 'string', 'min:4', 'max:160'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
            'refunded_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        if (! $this->rateLimit->allow('activation_refund', (string) $request->user()->id, 20, 3600)) {
            return response()->json([
                'error' => 'refund_rate_limited',
                'message' => 'Trop de remboursements. Réessaie plus tard.',
            ], 429);
        }

        try {
            $deposit = $this->refunds->refund(
                $request->user(),
                $data['public_reference'],
                $data['provider_reference'],
                $data['reason'],
                $data['refunded_at'] ?? null,
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'refund_unavailable',
                'message' => 'Le remboursement n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $deposit->status?->value,
            'public_reference' => $deposit->public_reference,
            'message' => 'Dépôt d’activation remboursé et comptabilisé.',
        ]);
    }
}
