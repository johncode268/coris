<?php

namespace App\Services;

use App\Enums\KycStatus;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Réception des ordres de bourse d'un investisseur.
 *
 * Aucun ordre n'est présenté comme exécuté : il est enregistré puis laissé à
 * l'état `pending` tant qu'aucun partenaire d'exécution n'a confirmé sa
 * transmission. Les disponibilités de fonds et de titres sont vérifiées côté
 * serveur, y compris les engagements des ordres encore ouverts.
 */
class OrderService
{
    private const OPEN_STATUSES = ['pending', 'submitted', 'partially_filled'];

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly MarketSessionService $session,
        private readonly OrderTransmissionService $transmission,
    ) {}

    /**
     * @param  array{symbol: string, side: string, order_type: string, quantity: int, limit_price_xof?: int|null, idempotency_key: string}  $data
     */
    public function place(User $user, array $data): Order
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $data['idempotency_key'])) {
            throw new OrderServiceException('invalid_order_request', 422, 'La clé anti-doublon de l’ordre est invalide.');
        }

        $symbol = strtoupper(trim($data['symbol']));
        $side = $data['side'];
        $type = $data['order_type'];
        $quantity = (int) $data['quantity'];
        $limit = $type === 'limit' ? (int) ($data['limit_price_xof'] ?? 0) : null;

        if ($quantity < 1 || $quantity > 10_000_000) {
            throw new OrderServiceException('invalid_order_quantity', 422, 'La quantité doit être un entier positif.');
        }

        if (in_array($side, ['buy', 'sell'], true) === false || in_array($type, ['market', 'limit'], true) === false) {
            throw new OrderServiceException('invalid_order_request', 422, 'Le sens ou le type d’ordre est invalide.');
        }

        if ($type === 'limit' && ($limit === null || $limit < 1)) {
            throw new OrderServiceException('invalid_limit_price', 422, 'Un ordre à cours limité exige un prix limite positif.');
        }

        $this->session->assertOpen();

        $idempotencyKey = hash('sha256', $user->id."\0".strtolower($data['idempotency_key']));

        $order = DB::transaction(function () use ($user, $symbol, $side, $type, $quantity, $limit, $idempotencyKey) {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->status?->value !== 'active') {
                throw new OrderServiceException('order_account_inactive', 403, 'Le compte doit être actif et vérifié pour transmettre un ordre.');
            }

            if ($lockedUser->latestKycSubmission?->status !== KycStatus::Approved) {
                throw new OrderServiceException('order_kyc_required', 403, 'Un dossier KYC approuvé est requis pour transmettre un ordre.');
            }

            $instrument = Instrument::query()
                ->where('symbol', $symbol)
                ->where('market_code', 'BRVM')
                ->lockForUpdate()
                ->first();

            if (! $instrument) {
                throw new OrderServiceException('order_instrument_unknown', 422, 'Cette valeur n’est pas disponible sur la BRVM.');
            }

            if ($instrument->status !== 'active' || ! $instrument->is_tradable) {
                throw new OrderServiceException('order_instrument_unavailable', 422, 'Cette valeur n’est pas ouverte à la négociation.');
            }

            $lot = max(1, (int) $instrument->lot_size);

            if ($quantity % $lot !== 0) {
                throw new OrderServiceException('order_lot_invalid', 422, 'La quantité doit respecter le lot de négociation de cette valeur.');
            }

            $existing = Order::query()
                ->where('user_id', $lockedUser->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $same = $existing->instrument_id === $instrument->id
                    && $existing->side?->value === $side
                    && $existing->order_type?->value === $type
                    && (int) $existing->quantity === $quantity
                    && (int) ($existing->limit_price_xof ?? 0) === (int) ($limit ?? 0);

                if (! $same) {
                    throw new OrderServiceException('order_idempotency_conflict', 409, 'Cette référence a déjà été utilisée pour un autre ordre.');
                }

                return $existing;
            }

            $price = $type === 'limit'
                ? (int) $limit
                : (int) ($instrument->latestQuote?->price_xof ?? 0);

            if ($price < 1) {
                throw new OrderServiceException('order_price_unavailable', 422, 'Aucun cours de référence n’est disponible pour cette valeur. Choisis un ordre à cours limité.');
            }

            $gross = $price * $quantity;
            $fee = (int) ceil($gross * $this->feeBps() / 10_000);

            $this->assertOrderBounds($gross);

            if (Order::query()
                ->where('user_id', $lockedUser->id)
                ->whereIn('status', self::OPEN_STATUSES)
                ->count() >= $this->maxOpenOrders()) {
                throw new OrderServiceException('too_many_open_orders', 409, 'Le nombre maximal d’ordres ouverts est atteint.');
            }

            if ($side === 'buy') {
                $available = $this->walletBalance($lockedUser->id) - $this->openBuyCommitment($lockedUser->id);

                if ($available < $gross + $fee) {
                    throw new OrderServiceException('order_insufficient_funds', 409, 'Le solde disponible ne couvre pas cet ordre et ses frais estimés.');
                }
            } else {
                $available = $this->holdings($lockedUser->id, $instrument->id) - $this->openSellQuantity($lockedUser->id, $instrument->id);

                if ($available < $quantity) {
                    throw new OrderServiceException('order_insufficient_securities', 409, 'Les titres disponibles ne couvrent pas cette quantité.');
                }
            }

            $order = Order::query()->create([
                'user_id' => $lockedUser->id,
                'instrument_id' => $instrument->id,
                'public_reference' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'side' => $side,
                'order_type' => $type,
                'quantity' => $quantity,
                'limit_price_xof' => $limit,
                'reference_price_xof' => $price,
                'estimated_fee_xof' => $fee,
                'status' => 'pending',
            ]);

            $this->audit->record(
                'order.submitted',
                'order',
                $order->public_reference,
                null,
                [
                    'symbol' => $instrument->symbol,
                    'side' => $side,
                    'order_type' => $type,
                    'quantity' => $quantity,
                    'reference_price_xof' => $price,
                    'estimated_fee_xof' => $fee,
                    'status' => 'pending',
                ],
                $lockedUser->id,
                $lockedUser->role?->value,
            );

            $this->notifications->queue($lockedUser, 'order.submitted', [
                'public_reference' => $order->public_reference,
                'symbol' => $instrument->symbol,
                'side' => $side,
                'quantity' => $quantity,
                'status' => 'pending',
            ]);

            return $order;
        });

        $this->transmission->transmit($user, $order);

        return $order->refresh();
    }

    private function assertOrderBounds(int $gross): void
    {
        $minimum = max(0, (int) config('coris.trading.minimum_order_xof', 0));

        if ($minimum > 0 && $gross < $minimum) {
            throw new OrderServiceException('order_below_minimum', 422, 'Le montant de l’ordre est inférieur au minimum autorisé.');
        }

        $maximum = max(0, (int) config('coris.trading.maximum_order_xof', 0));

        if ($maximum > 0 && $gross > $maximum) {
            throw new OrderServiceException('order_above_maximum', 422, 'Le montant de l’ordre dépasse le maximum autorisé.');
        }
    }

    private function maxOpenOrders(): int
    {
        return max(1, (int) config('coris.trading.max_open_orders_per_user', 25));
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

    private function openBuyCommitment(int $userId): int
    {
        return (int) Order::query()
            ->where('user_id', $userId)
            ->where('side', 'buy')
            ->whereIn('status', self::OPEN_STATUSES)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(limit_price_xof, reference_price_xof, 0)), 0) as total')
            ->value('total');
    }

    private function openSellQuantity(int $userId, int $instrumentId): int
    {
        return (int) Order::query()
            ->where('user_id', $userId)
            ->where('instrument_id', $instrumentId)
            ->where('side', 'sell')
            ->whereIn('status', self::OPEN_STATUSES)
            ->sum('quantity');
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

    private function feeBps(): int
    {
        $value = DB::table('settings')->where('setting_key', 'trading_fee_bps')->value('setting_value');
        $bps = is_numeric($value) ? (int) $value : (int) config('coris.trading.fee_bps', 50);

        return max(0, min(10_000, $bps));
    }
}
