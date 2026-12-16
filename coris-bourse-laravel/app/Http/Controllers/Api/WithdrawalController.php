<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\RateLimitService;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalController
{
    use ApiResponds;

    public function __construct(
        private readonly WithdrawalService $withdrawals,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function book(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'amount_xof' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'uuid'],
            'destination_operator' => ['required', 'string', 'max:80'],
            'destination_phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_booking', (string) $request->user()->id, 20, 3600)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop de demandes. Réessaie plus tard.',
            ], 429);
        }

        $target = User::query()->whereKey((int) $data['user_id'])->first();

        if (! $target) {
            return response()->json([
                'error' => 'investor_not_found',
                'message' => 'Ce compte investisseur est introuvable.',
            ], 404);
        }

        try {
            $withdrawal = $this->withdrawals->requestForUser(
                $request->user(),
                $target,
                (int) $data['amount_xof'],
                $data['idempotency_key'],
                trim($data['destination_operator']),
                trim($data['destination_phone']),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_request_unavailable',
                'message' => 'La demande de retrait n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => 'requested',
            'public_reference' => $withdrawal->public_reference,
            'message' => 'La demande est enregistrée pour examen. Aucun paiement ni débit n’a été exécuté.',
        ], 202);
    }

    public function request(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount_xof' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'uuid'],
            'destination_operator' => ['required', 'string', 'max:80'],
            'destination_phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
        ]);

        $investor = $request->user();

        if (! $investor) {
            return response()->json([
                'error' => 'authentication_required',
                'message' => 'Connecte-toi pour demander un retrait.',
            ], 401);
        }

        if (! $this->rateLimit->allow('investor_withdrawal_request', (string) $investor->id, 5, 3600)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop de demandes. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->requestByInvestor(
                $investor,
                (int) $data['amount_xof'],
                $data['idempotency_key'],
                trim($data['destination_operator']),
                trim($data['destination_phone']),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_request_unavailable',
                'message' => 'La demande de retrait n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => 'requested',
            'public_reference' => $withdrawal->public_reference,
            'message' => 'Votre demande est enregistrée pour examen par l’administration. Aucun débit n’a encore été effectué.',
        ], 202);
    }

    public function reject(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_rejection', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop de décisions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $this->withdrawals->reject($request->user(), $data['public_reference'], trim($data['reason']));
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_decision_unavailable',
                'message' => 'Le refus n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => 'rejected',
            'message' => 'La demande a été refusée et le motif a été journalisé.',
        ]);
    }

    public function destination(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_destination', (string) $request->user()->id, 10, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop de consultations. Réessaie plus tard.',
            ], 429);
        }

        try {
            $result = $this->withdrawals->revealDestination($request->user(), $data['public_reference']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_destination_unavailable',
                'message' => 'Les coordonnées ne peuvent pas être consultées maintenant.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'public_reference' => $result['public_reference'],
            'country' => $result['country'],
            'operator' => $result['operator'],
            'phone' => $result['phone'],
            'notice' => 'Consultation journalisée. Affiche ces coordonnées uniquement pour traiter cette demande.',
        ]);
    }

    public function approve(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_approval', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop de décisions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->approve(
                $request->user(),
                $data['public_reference'],
                trim($data['reason']),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_approval_unavailable',
                'message' => 'L’approbation n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $withdrawal->status?->value,
            'fee_xof' => $withdrawal->fee_xof,
            'net_amount_xof' => $withdrawal->net_amount_xof,
            'message' => 'Demande approuvée. Les fonds sont réservés sur le compte du client.',
        ]);
    }

    public function execute(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_execution', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop d’actions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->startExecution($request->user(), $data['public_reference']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_execution_unavailable',
                'message' => 'Le passage en exécution n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $withdrawal->status?->value,
            'message' => 'La demande est marquée en cours d’exécution. Le paiement reste à constater.',
        ]);
    }

    public function paid(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'provider_reference' => ['required', 'string', 'min:4', 'max:160'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_payment', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop d’actions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->markPaid(
                $request->user(),
                $data['public_reference'],
                trim($data['provider_reference']),
                $data['paid_at'] ?? null,
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_payment_unavailable',
                'message' => 'Le paiement n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $withdrawal->status?->value,
            'provider_reference' => $withdrawal->provider_reference,
            'message' => 'Paiement constaté et comptabilisé.',
        ]);
    }

    public function fail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_failure', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop d’actions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->markFailed(
                $request->user(),
                $data['public_reference'],
                trim($data['reason']),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_failure_unavailable',
                'message' => 'L’échec n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $withdrawal->status?->value,
            'message' => 'Échec enregistré. Les fonds retenus ont été restitués au client.',
        ]);
    }

    public function reconcile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_reference' => ['required', 'uuid'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->rateLimit->allow('admin_withdrawal_reconciliation', (string) $request->user()->id, 30, 900)) {
            return response()->json([
                'error' => 'withdrawal_rate_limited',
                'message' => 'Trop d’actions. Réessaie plus tard.',
            ], 429);
        }

        try {
            $withdrawal = $this->withdrawals->reconcile(
                $request->user(),
                $data['public_reference'],
                trim((string) ($data['note'] ?? '')),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'withdrawal_reconciliation_unavailable',
                'message' => 'Le rapprochement n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'status' => $withdrawal->status?->value,
            'message' => 'Retrait rapproché et clôturé.',
        ]);
    }
}
