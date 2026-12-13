<?php

namespace App\Http\Controllers\Api;

use App\Services\OrderExecutionService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Enregistrement des exécutions et annulations d'ordres par le personnel.
 *
 * Ces routes ne transmettent rien au courtier : elles constatent une
 * confirmation déjà reçue du partenaire (référence d'exécution obligatoire).
 */
class AdminOrderController
{
    use ApiResponds;

    public function __construct(
        private readonly OrderExecutionService $executions,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function execute(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_reference' => ['required', 'uuid'],
            'fill_reference' => ['required', 'string', 'min:3', 'max:160'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'price_xof' => ['required', 'integer', 'min:1', 'max:100000000'],
            'fee_xof' => ['required', 'integer', 'min:0', 'max:10000000'],
            'executed_at' => ['required', 'date'],
        ]);

        if (! $this->rateLimit->allow('admin_order_execution', (string) $request->user()->id, 120, 3600)) {
            return response()->json([
                'error' => 'order_execution_rate_limited',
                'message' => 'Trop d’exécutions enregistrées. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->executions->record($request->user(), $data);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'order_execution_failed',
                'message' => 'L’exécution n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'duplicate' => $result['duplicate'],
            'order' => [
                'public_reference' => $result['order']->public_reference,
                'status' => $result['order']->status?->value,
                'broker_reference' => $result['order']->broker_reference,
            ],
            'fill' => [
                'reference' => $result['fill']->provider_fill_reference,
                'quantity' => (int) $result['fill']->quantity,
                'price_xof' => (int) $result['fill']->price_xof,
                'fee_xof' => (int) $result['fill']->fee_xof,
                'executed_at' => $result['fill']->executed_at?->toIso8601String(),
            ],
        ], $result['duplicate'] ? 200 : 201);
    }

    public function cancel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_reference' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        if (! $this->rateLimit->allow('admin_order_cancel', (string) $request->user()->id, 60, 3600)) {
            return response()->json([
                'error' => 'order_cancel_rate_limited',
                'message' => 'Trop d’annulations enregistrées. Réessaie plus tard.',
            ], 429);
        }

        try {
            $order = $this->executions->cancel($request->user(), $data['order_reference'], $data['reason']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'order_cancel_failed',
                'message' => 'L’annulation n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'order' => [
                'public_reference' => $order->public_reference,
                'status' => $order->status?->value,
            ],
        ]);
    }
}
