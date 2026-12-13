<?php

namespace App\Services;

use App\Models\AdminFinancialOperation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opérations financières administrées sur le compte d'un investisseur.
 *
 * Un administrateur ne peut agir que dans la limite de la permission
 * financière qui lui a été déléguée (plafond, échéance). Le super-administrateur
 * n'est pas plafonné. Chaque mouvement produit une écriture en partie double,
 * une opération historisée et une trace d'audit.
 *
 * Ces mouvements sont des écritures internes (`simulated = true`) : ils ne
 * valent pas preuve de paiement fournisseur.
 */
class AdminFinancialService
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly LedgerService $ledger,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array{operation_type: string, user_id: int, amount_xof: int, reason: string, idempotency_key: string, external_reference?: string|null}  $data
     */
    public function execute(User $actor, array $data): AdminFinancialOperation
    {
        $type = $data['operation_type'];
        $amount = (int) $data['amount_xof'];
        $targetId = (int) $data['user_id'];
        $reason = trim($data['reason']);
        $externalReference = isset($data['external_reference']) ? trim((string) $data['external_reference']) : null;

        if (! in_array($type, ['deposit', 'withdrawal'], true)) {
            throw new AdminFinancialServiceException('invalid_financial_operation', 422, 'Seuls les dépôts et retraits administrés sont autorisés ici.');
        }

        if ($amount < 1 || $amount > 100_000_000) {
            throw new AdminFinancialServiceException('invalid_financial_amount', 422, 'Le montant doit être un entier positif dans la limite autorisée.');
        }

        if (mb_strlen($reason) < 8 || mb_strlen($reason) > 1000) {
            throw new AdminFinancialServiceException('invalid_financial_reason', 422, 'Un motif d’au moins 8 caractères est obligatoire.');
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $data['idempotency_key']) !== 1) {
            throw new AdminFinancialServiceException('invalid_financial_operation', 422, 'La clé anti-doublon est invalide.');
        }

        $permission = 'admin.financial.'.$type;

        if (! $this->rbac->hasPermission($actor, $permission)) {
            throw new AdminFinancialServiceException('permission_denied', 403, 'Cette permission financière ne t’a pas été déléguée.');
        }

        $limit = $this->rbac->amountLimit($actor, $permission);

        if ($limit !== null && $amount > $limit) {
            throw new AdminFinancialServiceException('amount_exceeds_delegation', 403, 'Le montant dépasse le plafond de ta délégation financière.');
        }

        $idempotencyKey = hash('sha256', 'admin-financial:'.$actor->id."\0".strtolower($data['idempotency_key']));

        return DB::transaction(function () use ($actor, $type, $amount, $targetId, $reason, $externalReference, $idempotencyKey) {
            $existing = AdminFinancialOperation::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $same = $existing->operation_type === $type
                    && (int) $existing->user_id === $targetId
                    && (int) $existing->amount_xof === $amount;

                if (! $same) {
                    throw new AdminFinancialServiceException('financial_idempotency_conflict', 409, 'Cette référence a déjà été utilisée pour une autre opération.');
                }

                return $existing;
            }

            $target = User::query()
                ->whereKey($targetId)
                ->where('role', 'investor')
                ->lockForUpdate()
                ->first();

            if (! $target) {
                throw new AdminFinancialServiceException('investor_not_found', 404, 'Ce compte investisseur est introuvable.');
            }

            if ($target->status?->value === 'suspended') {
                throw new AdminFinancialServiceException('investor_suspended', 409, 'Ce compte est suspendu et ne peut pas recevoir d’opération.');
            }

            if ($type === 'withdrawal' && $this->walletBalance($target->id) < $amount) {
                throw new AdminFinancialServiceException('insufficient_wallet_balance', 409, 'Le solde interne du client ne couvre pas ce retrait.');
            }

            $lines = $type === 'deposit'
                ? [
                    [
                        'account' => 'cash_xof',
                        'debit' => $amount,
                        'description' => 'Encaissement interne administré',
                    ],
                    [
                        'account' => 'wallet_xof',
                        'owner' => $target,
                        'credit' => $amount,
                        'description' => 'Crédit du portefeuille client',
                    ],
                ]
                : [
                    [
                        'account' => 'wallet_xof',
                        'owner' => $target,
                        'debit' => $amount,
                        'description' => 'Débit du portefeuille client',
                    ],
                    [
                        'account' => 'cash_xof',
                        'credit' => $amount,
                        'description' => 'Décaissement interne administré',
                    ],
                ];

            $transaction = $this->ledger->post(
                lines: $lines,
                description: $type === 'deposit'
                    ? 'Dépôt administré sur compte investisseur'
                    : 'Retrait administré sur compte investisseur',
                sourceType: 'admin_financial_operation',
                sourceId: null,
                actor: $actor,
                currency: 'XOF',
                idempotencyKey: hash('sha256', 'coris:admin-financial:v1:'.$idempotencyKey),
            );

            $operation = AdminFinancialOperation::query()->create([
                'public_reference' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'operation_type' => $type,
                'deposit_purpose' => $type === 'deposit' ? 'general' : null,
                'user_id' => $target->id,
                'actor_user_id' => $actor->id,
                'actor_role' => $actor->role?->value ?? 'unknown',
                'amount_xof' => $amount,
                'reason' => $reason,
                'external_reference' => $externalReference !== '' ? mb_substr($externalReference, 0, 160) : null,
                'ledger_transaction_id' => $transaction->id,
                'simulated' => true,
                'created_at' => now(),
            ]);

            $this->audit->record(
                'admin.finance.'.$type,
                'admin_financial_operation',
                $operation->public_reference,
                null,
                [
                    'user_id' => $target->id,
                    'operation_type' => $type,
                    'amount_xof' => $amount,
                    'reason' => $reason,
                    'simulated' => true,
                    'external_reference' => $operation->external_reference,
                ],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($target, 'admin.finance.'.$type, [
                'public_reference' => $operation->public_reference,
                'operation_type' => $type,
                'amount_xof' => $amount,
                'status' => 'ledger_only',
            ]);

            return $operation;
        });
    }

    private function walletBalance(int $userId): int
    {
        return (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId)
            ->where('la.account_code', 'wallet_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');
    }
}
