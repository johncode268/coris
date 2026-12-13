<?php

namespace App\Http\Controllers\Api;

use App\Services\OrderService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    use ApiResponds;

    public function __construct(
        private readonly OrderService $orders,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function place(Request $request): JsonResponse
    {
        $data = $request->validate([
            'symbol' => ['required', 'string', 'max:20'],
            'side' => ['required', 'string', 'in:buy,sell'],
            'order_type' => ['required', 'string', 'in:market,limit'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'limit_price_xof' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('investor_order_submit', (string) $request->user()->id, 30, 3600)) {
            return response()->json([
                'error' => 'order_rate_limited',
                'message' => 'Trop d’ordres transmis. Réessaie plus tard.',
            ], 429);
        }

        try {
            $order = $this->orders->place($request->user(), $data);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'order_submission_failed',
                'message' => 'L’ordre n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $order->status?->value,
            'order' => [
                'public_reference' => $order->public_reference,
                'symbol' => strtoupper($data['symbol']),
                'side' => $order->side?->value,
                'order_type' => $order->order_type?->value,
                'quantity' => (int) $order->quantity,
                'limit_price_xof' => $order->limit_price_xof,
                'reference_price_xof' => $order->reference_price_xof,
                'estimated_fee_xof' => (int) $order->estimated_fee_xof,
            ],
            'message' => 'Ordre enregistré. Il reste en attente de transmission à l’intermédiaire : aucun prix d’exécution n’est garanti.',
        ], 201);
    }
}
