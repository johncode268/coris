<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Fill;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement des exécutions confirmées par le courtier / la SGI.
 *
 * Aucune exécution n'est inventée : chaque ligne (fill) doit citer la
 * référence transmise par le partenaire d'exécution. Tant qu'aucun courtier
 * n'est raccordé, cet endpoint reste le seul moyen de faire évoluer un ordre
 * au-delà de `pending`, et il exige une action explicite du personnel habilité.
 *
 * Les écritures comptables restent en partie double : le portefeuille du
 * client est débité (achat) ou crédité (vente), la contrepartie est le compte
 * de règlement courtier et les frais sont portés par un compte de produit.
 */
class OrderExecutionService
{
    private const MAX_FILL_PRICE_XOF = 100_000_000;

    private const MAX_FEE_RATIO_BPS = 1_000;

    private const MARKET_PRICE_TOLERANCE_BPS = 2_000;

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array{order_reference: string, fill_reference: string, quantity: int, price_xof: int, fee_xof: int, executed_at: string}  $data
     * @return array{fill: Fill, order: Order, duplicate: bool}
     */
    public function record(User $actor, array $data): array
    {
        $reference = strtolower(trim($data['order_reference']));
        $fillReference = trim($data['fill_reference']);
        $quantity = (int) $data['quantity'];
        $price = (int) $data['price_xof'];
        $fee = (int) $data['fee_xof'];

        if ($quantity < 1) {
            throw new OrderServiceException('invalid_fill_quantity', 422, 'La quantité exécutée doit être un entier positif.');
        }

        if ($price < 1 || $price > self::MAX_FILL_PRICE_XOF) {
            throw new OrderServiceException('invalid_fill_price', 422, 'Le prix d’exécution est hors limites.');
        }

        if ($fee < 0 || $fee > (int) ceil($price * $quantity * self::MAX_FEE_RATIO_BPS / 10_000)) {
            throw new OrderServiceException('invalid_fill_fee', 422, 'Les frais d’exécution sont hors limites.');
        }

        if ($fillReference === '' || mb_strlen($fillReference) > 160) {
            throw new OrderServiceException('invalid_fill_reference', 422, 'La référence d’exécution du courtier est obligatoire (160 caractères maximum).');
        }

        try {
            $executedAt = Carbon::parse($data['executed_at']);
        } catch (\Throwable) {
            throw new OrderServiceException('invalid_execution_date', 422, 'La date d’exécution est invalide.');
        }

        if ($executedAt->isAfter(now()->addMinutes(5))) {
            throw new OrderServiceException('invalid_execution_date', 422, 'La date d’exécution ne peut pas être dans le futur.');
        }

        return DB::transaction(function () use ($actor, $reference, $fillReference, $quantity, $price, $fee, $executedAt) {
            $order = Order::query()
                ->where('public_reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new OrderServiceException('order_not_found', 404, 'Cet ordre est introuvable.');
            }

            $existing = Fill::query()
                ->where('provider_fill_reference', $fillReference)
                ->first();

            if ($existing) {
                if ((int) $existing->order_id !== (int) $order->id) {
                    throw new OrderServiceException('fill_reference_conflict', 409, 'Cette référence d’exécution appartient déjà à un autre ordre.');
                }

                return ['fill' => $existing, 'order' => $order, 'duplicate' => true];
            }

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Submitted, OrderStatus::PartiallyFilled], true)) {
                throw new OrderServiceException('order_not_executable', 409, 'Cet ordre n’est plus ouvert à l’exécution.');
            }

            if ($executedAt->isBefore($order->created_at->copy()->subMinutes(5))) {
                throw new OrderServiceException('invalid_execution_date', 422, 'La date d’exécution précède la réception de l’ordre.');
            }

            $filled = (int) Fill::query()->where('order_id', $order->id)->sum('quantity');
            $remaining = (int) $order->quantity - $filled;

            if ($quantity > $remaining) {
                throw new OrderServiceException('fill_quantity_exceeds_order', 409, 'La quantité exécutée dépasse le reliquat de l’ordre.');
            }

            if ($order->order_type === OrderType::Limit && $order->limit_price_xof !== null) {
                $limit = (int) $order->limit_price_xof;

                if ($order->side?->value === 'buy' && $price > $limit) {
                    throw new OrderServiceException('fill_price_above_limit', 422, 'Le prix d’exécution dépasse la limite d’achat.');
                }

                if ($order->side?->value === 'sell' && $price < $limit) {
                    throw new OrderServiceException('fill_price_below_limit', 422, 'Le prix d’exécution est inférieur à la limite de vente.');
                }
            }

            if ($order->order_type === OrderType::Market && (int) $order->reference_price_xof > 0) {
                $referencePrice = (int) $order->reference_price_xof;
                $low = $referencePrice * (10_000 - self::MARKET_PRICE_TOLERANCE_BPS) / 10_000;
                $high = $referencePrice * (10_000 + self::MARKET_PRICE_TOLERANCE_BPS) / 10_000;

                if ($price < $low || $price > $high) {
                    throw new OrderServiceException('fill_price_out_of_range', 422, 'Le prix d’exécution s’écarte trop du cours de référence.');
                }
            }

            $owner = User::query()->whereKey($order->user_id)->firstOrFail();
            $gross = $price * $quantity;

            if ($order->side?->value === 'buy') {
                $available = $this->walletBalance($owner->id);

                if ($available < $gross + $fee) {
                    throw new OrderServiceException('insufficient_wallet_balance', 409, 'Le solde du client ne couvre pas cette exécution.');
                }
            } else {
                $holdings = $this->holdings($owner->id, (int) $order->instrument_id);

                if ($holdings < $quantity) {
                    throw new OrderServiceException('insufficient_securities', 409, 'Les titres du client ne couvrent pas cette exécution.');
                }
            }

            $fill = Fill::query()->create([
                'order_id' => $order->id,
                'provider_fill_reference' => $fillReference,
                'quantity' => $quantity,
                'price_xof' => $price,
                'fee_xof' => $fee,
                'executed_at' => $executedAt,
            ]);

            $lines = $order->side?->value === 'buy'
                ? [
                    ['account' => 'wallet_xof', 'owner' => $owner, 'debit' => $gross + $fee, 'description' => 'Règlement d’un achat exécuté'],
                    ['account' => 'broker_settlement_xof', 'credit' => $gross, 'description' => 'Contrepartie courtier sur achat'],
                    ['account' => 'fee_income_xof', 'credit' => $fee, 'description' => 'Frais de courtage sur achat'],
                ]
                : [
                    ['account' => 'broker_settlement_xof', 'debit' => $gross, 'description' => 'Contrepartie courtier sur vente'],
                    ['account' => 'wallet_xof', 'owner' => $owner, 'credit' => $gross - $fee, 'description' => 'Produit net d’une vente exécutée'],
                    ['account' => 'fee_income_xof', 'credit' => $fee, 'description' => 'Frais de courtage sur vente'],
                ];

            $this->ledger->post(
                lines: array_values(array_filter($lines, fn ($line) => (int) ($line['debit'] ?? 0) > 0 || (int) ($line['credit'] ?? 0) > 0)),
                description: 'Exécution d’ordre confirmée par le courtier',
                sourceType: 'order_fill',
                sourceId: $fill->id,
                actor: $actor,
                currency: 'XOF',
                idempotencyKey: hash('sha256', 'coris:order_fill:v1:'.$fill->id),
            );

            $newFilled = $filled + $quantity;
            $status = $newFilled >= (int) $order->quantity
                ? OrderStatus::Filled
                : OrderStatus::PartiallyFilled;
            $previousStatus = $order->status->value;

            $order->forceFill([
                'status' => $status,
                'broker_reference' => $order->broker_reference ?: $fillReference,
            ])->save();

            $this->audit->record(
                'order.executed',
                'order',
                $order->public_reference,
                ['status' => $previousStatus],
                [
                    'fill_reference' => $fillReference,
                    'quantity' => $quantity,
                    'price_xof' => $price,
                    'fee_xof' => $fee,
                    'filled_quantity' => $newFilled,
                    'status' => $status->value,
                ],
                $owner->id,
                $owner->role?->value,
            );

            $this->notifications->queue($owner, 'order.executed', [
                'public_reference' => $order->public_reference,
                'quantity' => $quantity,
                'price_xof' => $price,
                'status' => $status->value,
            ]);

            return ['fill' => $fill, 'order' => $order, 'duplicate' => false];
        });
    }

    public function cancel(User $actor, string $orderReference, string $reason): Order
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 8) {
            throw new OrderServiceException('invalid_cancel_reason', 422, 'Le motif d’annulation doit contenir au moins 8 caractères.');
        }

        return DB::transaction(function () use ($actor, $orderReference, $reason) {
            $order = Order::query()
                ->where('public_reference', strtolower(trim($orderReference)))
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new OrderServiceException('order_not_found', 404, 'Cet ordre est introuvable.');
            }

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Submitted, OrderStatus::PartiallyFilled], true)) {
                throw new OrderServiceException('order_not_cancellable', 409, 'Cet ordre ne peut plus être annulé.');
            }

            $previous = $order->status;

            $order->forceFill(['status' => OrderStatus::Cancelled])->save();

            $this->audit->record(
                'order.cancelled',
                'order',
                $order->public_reference,
                ['status' => $previous->value],
                ['status' => OrderStatus::Cancelled->value, 'reason' => $reason],
                $order->user_id,
                $order->user?->role?->value,
            );

            $owner = User::query()->whereKey($order->user_id)->first();

            if ($owner) {
                $this->notifications->queue($owner, 'order.cancelled', [
                    'public_reference' => $order->public_reference,
                    'reason' => $reason,
                    'status' => OrderStatus::Cancelled->value,
                ]);
            }

            return $order;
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

    private function holdings(int $userId, int $instrumentId): int
    {
        return (int) DB::table('fills as f')
            ->join('orders as o', 'o.id', '=', 'f.order_id')
            ->where('o.user_id', $userId)
            ->where('o.instrument_id', $instrumentId)
            ->selectRaw("COALESCE(SUM(CASE WHEN o.side = 'buy' THEN f.quantity ELSE -f.quantity END), 0) as quantity")
            ->value('quantity');
    }
}
