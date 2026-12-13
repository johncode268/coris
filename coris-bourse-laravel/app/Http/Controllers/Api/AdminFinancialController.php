<?php

namespace App\Http\Controllers\Api;

use App\Services\AdminFinancialService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFinancialController
{
    use ApiResponds;

    public function __construct(
        private readonly AdminFinancialService $operations,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function execute(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_type' => ['required', 'string', 'in:deposit,withdrawal'],
            'user_id' => ['required', 'integer', 'min:1'],
            'amount_xof' => ['required', 'integer', 'min:1', 'max:100000000'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
            'idempotency_key' => ['required', 'uuid'],
            'external_reference' => ['nullable', 'string', 'max:160'],
        ]);

        if (! $this->rateLimit->allow('admin_financial_operation', (string) $request->user()->id, 60, 3600)) {
            return response()->json([
                'error' => 'financial_operation_rate_limited',
                'message' => 'Trop d’opérations financières. Réessaie plus tard.',
            ], 429);
        }

        try {
            $operation = $this->operations->execute($request->user(), $data);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'financial_operation_failed',
                'message' => 'L’opération financière n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'operation' => [
                'public_reference' => $operation->public_reference,
                'operation_type' => $operation->operation_type,
                'user_id' => (int) $operation->user_id,
                'amount_xof' => (int) $operation->amount_xof,
                'simulated' => (bool) $operation->simulated,
            ],
            'message' => 'Opération enregistrée en partie double. Elle reste une écriture interne, sans preuve de paiement prestataire.',
        ], 201);
    }
}
