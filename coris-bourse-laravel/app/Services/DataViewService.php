<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Instrument;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Vues de lecture de l'API /data. La liste blanche et les permissions sont
 * contrôlées par le contrôleur avant d'appeler ce service.
 */
class DataViewService
{
    public const PAGE_SIZE = 50;

    public function __construct(private readonly BrvmMarketService $brvm) {}

    /** @return array{view: string, page: int, page_size: int, total: int, metrics: ?array, rows: array} */
    public function fetch(string $view, ?User $actor, int $page): array
    {
        $page = max(1, min(10000, $page));
        $offset = ($page - 1) * self::PAGE_SIZE;
        $userId = (int) ($actor?->id ?? 0);

        [$rows, $metrics, $total] = match ($view) {
            'market' => $this->market(false, $offset),
            'investor.summary' => $this->investorSummary($userId),
            'investor.kyc' => $this->investorKyc($userId, $offset),
            'investor.orders' => $this->investorOrders($userId, $offset),
            'investor.portfolio' => $this->investorPortfolio($userId, $offset),
            'investor.deposits' => $this->investorDeposits($userId, $offset),
            'investor.withdrawals' => $this->investorWithdrawals($userId, $offset),
            'investor.ledger' => $this->investorLedger($userId, $offset),
            'investor.settings' => $this->investorSettings($userId),
            'notifications' => $this->notifications($userId, $offset),
            'admin.summary' => $this->adminSummary(),
            'admin.kyc' => $this->adminKyc($offset),
            'admin.users' => $this->adminUsers($offset),
            'admin.instruments' => $this->market(true, $offset),
            'admin.orders' => $this->adminOrders($offset),
            'admin.deposits' => $this->adminDeposits($offset),
            'admin.withdrawals' => $this->adminWithdrawals($actor, $offset),
            'admin.requests' => $this->contactRequests($offset),
            'admin.ledger' => $this->adminLedger($offset),
            'admin.audit' => $this->auditLogs($offset, true),
            'admin.settings' => $this->settingsList($offset),
            'admin.staff' => $this->staffList($offset),
            'admin.financial_operations' => $this->financialOperations($offset),
            'admin.financial_users' => $this->financialUsers($offset),
            'super_admin.summary' => $this->superAdminSummary(),
            'super_admin.users' => $this->superAdminUsers($offset),
            'super_admin.staff' => $this->superAdminStaff($offset),
            'super_admin.permissions' => $this->permissions($offset),
            'super_admin.transactions' => $this->financialOperations($offset),
            'super_admin.audit' => $this->auditLogs($offset, false),
            'super_admin.settings' => $this->settingsList($offset, true),
            'super_admin.setting_history' => $this->settingHistory($offset),
            default => [[], null, 0],
        };

        return [
            'view' => $view,
            'page' => $page,
            'page_size' => self::PAGE_SIZE,
            'total' => $total,
            'metrics' => $metrics,
            'rows' => $rows,
        ];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function market(bool $includeAll, int $offset): array
    {
        $query = Instrument::query()
            ->where('market_code', 'BRVM')
            ->when(! $includeAll, fn ($builder) => $builder->where('status', 'active'))
            ->orderBy('symbol');

        $total = (clone $query)->count();
        $instruments = $query->with('latestQuote')->offset($offset)->limit(self::PAGE_SIZE)->get();

        // Cours BRVM en direct (source officielle, différé de 15 min) : ils
        // remplacent les dernières valeurs du référentiel local quand ils sont
        // disponibles ; sinon on garde la dernière valeur connue en base.
        $live = $this->brvm->quotesBySymbol();

        $rows = $instruments->map(function (Instrument $instrument) use ($includeAll, $live) {
            $quote = $instrument->latestQuote;
            $direct = $live[strtoupper($instrument->symbol)] ?? null;

            $row = [
                'symbol' => $instrument->symbol,
                'name' => $instrument->name,
                'sector' => $instrument->sector,
                'currency' => $instrument->currency,
                'status' => $instrument->status,
                'price_xof' => $direct['close'] ?? $quote?->price_xof,
                'change_percent' => $direct['change'] ?? $quote?->change_percent,
                'volume' => $direct['volume'] ?? $quote?->volume,
                'global_capitalization_xof' => $quote?->global_capitalization_xof,
                'observed_at' => $direct['observed_at'] ?? $quote?->observed_at?->format('Y-m-d H:i'),
                'live' => $direct !== null,
            ];

            if ($includeAll) {
                $row['is_tradable'] = (bool) $instrument->is_tradable;
            }

            return $row;
        })->all();

        return [$rows, null, $total];
    }

    /** @return array{0: array, 1: array, 2: int} */
    private function investorSummary(int $userId): array
    {
        $confirmed = (int) DB::table('deposits')
            ->where('user_id', $userId)
            ->where('status', 'confirmed')
            ->whereNotNull('provider_verified_at')
            ->where('provider', '<>', 'admin_manual_ledger')
            ->sum('amount_xof');

        $pending = (int) DB::table('deposits')
            ->where('user_id', $userId)
            ->whereIn('status', ['initiated', 'pending'])
            ->where('provider', '<>', 'admin_manual_ledger')
            ->sum('amount_xof');

        $balance = (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId)
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');

        $status = DB::table('users')->where('id', $userId)->value('status');

        $metrics = [
            ['Solde interne du registre comptable', $this->money($balance).' XOF'],
            ['Dépôts vérifiés par prestataire', $this->money($confirmed).' XOF'],
            ['Dépôts prestataire en attente', $this->money($pending).' XOF'],
            ['État du compte', (string) $status],
        ];

        return [[], $metrics, 0];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorKyc(int $userId, int $offset): array
    {
        $query = DB::table('kyc_submissions')->where('user_id', $userId)->orderByDesc('id');

        return [
            $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
                'document_type', 'document_last4', 'status', 'submitted_at', 'reviewed_at', 'rejection_reason',
            ])->map(fn ($row) => (array) $row)->all(),
            null,
            $query->count(),
        ];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorOrders(int $userId, int $offset): array
    {
        $query = DB::table('orders as o')
            ->join('instruments as i', 'i.id', '=', 'o.instrument_id')
            ->where('o.user_id', $userId)
            ->orderByDesc('o.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'o.public_reference', 'i.symbol', 'i.name as instrument', 'o.side', 'o.order_type',
            'o.quantity', 'o.limit_price_xof', 'o.reference_price_xof', 'o.status', 'o.created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorPortfolio(int $userId, int $offset): array
    {
        $rows = DB::table('fills as f')
            ->join('orders as o', 'o.id', '=', 'f.order_id')
            ->join('instruments as i', 'i.id', '=', 'o.instrument_id')
            ->where('o.user_id', $userId)
            ->groupBy('i.id', 'i.symbol', 'i.name')
            ->selectRaw("i.symbol, i.name, SUM(CASE WHEN o.side = 'buy' THEN f.quantity ELSE -f.quantity END) as quantity")
            ->havingRaw('SUM(CASE WHEN o.side = \'buy\' THEN f.quantity ELSE -f.quantity END) > 0')
            ->orderBy('i.symbol')
            ->get();

        $result = $rows->map(function ($row) {
            $instrumentId = DB::table('instruments')->where('symbol', $row->symbol)->value('id');

            $price = $instrumentId === null
                ? null
                : DB::table('market_quotes')
                    ->where('instrument_id', $instrumentId)
                    ->orderByDesc('observed_at')
                    ->value('price_xof');

            return [
                'symbol' => $row->symbol,
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
                'last_price_xof' => $price,
            ];
        })->slice($offset, self::PAGE_SIZE)->values()->all();

        return [$result, null, $rows->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorDeposits(int $userId, int $offset): array
    {
        $query = DB::table('deposits')->where('user_id', $userId)->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'public_reference', 'provider', 'amount_xof', 'currency', 'status', 'confirmed_at', 'created_at',
        ])->map(function ($row) {
            $row = (array) $row;

            if ($row['provider'] === 'admin_manual_ledger') {
                $row['provider'] = 'Écriture interne simulée';
                $row['status'] = 'simulation';
            }

            return $row;
        })->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorWithdrawals(int $userId, int $offset): array
    {
        $withdrawals = DB::table('withdrawals')
            ->where('user_id', $userId)
            ->get([
                'public_reference', 'amount_xof', 'amount_xaf', 'fee_xof', 'fee_bearer',
                'destination_country', 'status', 'decision_reason', 'created_at',
            ])->map(fn ($row) => (array) $row);

        $operations = DB::table('admin_financial_operations as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('o.user_id', $userId)
            ->whereIn('o.operation_type', ['withdrawal', 'correction_withdrawal'])
            ->get([
                'o.public_reference', 'o.amount_xof', 'o.reason as decision_reason', 'o.created_at',
                'u.country_code as destination_country',
            ])->map(fn ($row) => [
                'public_reference' => $row->public_reference,
                'amount_xof' => $row->amount_xof,
                'amount_xaf' => $row->amount_xof,
                'fee_xof' => 0,
                'fee_bearer' => 'undefined',
                'destination_country' => $row->destination_country,
                'status' => 'ledger_only',
                'decision_reason' => $row->decision_reason,
                'created_at' => $row->created_at,
            ]);

        $all = $withdrawals->concat($operations)
            ->sortByDesc('created_at')
            ->values();

        $wallet = (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId)
            ->where('la.account_code', 'wallet_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');

        $cumulative = (int) DB::table('deposits')
            ->where('user_id', $userId)
            ->where('status', 'confirmed')
            ->whereNotNull('provider_verified_at')
            ->where('provider', '<>', 'admin_manual_ledger')
            ->sum('amount_xof');

        $threshold = (int) DB::table('settings')->where('setting_key', 'withdrawal_deposit_cumulative_xof')->value('setting_value');
        $minimum = (int) DB::table('settings')->where('setting_key', 'withdrawal_min_xof')->value('setting_value');

        $metrics = [
            ['Solde portefeuille', $this->money($wallet).' XOF'],
            ['Dépôts confirmés', $this->money($cumulative).' XOF'],
            ['Seuil de dépôts', $this->money($threshold > 0 ? $threshold : 500000).' XOF'],
            ['Montant minimum de retrait', $this->money($minimum > 0 ? $minimum : 20000).' XOF'],
        ];

        return [$all->slice($offset, self::PAGE_SIZE)->values()->all(), $metrics, $all->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorLedger(int $userId, int $offset): array
    {
        $base = DB::table('ledger_transactions as t')
            ->join('ledger_entries as le', 'le.transaction_id', '=', 't.id')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId);

        $rows = (clone $base)->orderByDesc('t.id')->offset($offset)->limit(self::PAGE_SIZE)->get([
            't.public_reference', 't.description', 't.currency', 'la.account_code',
            'le.debit_amount', 'le.credit_amount', 't.posted_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, (clone $base)->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function investorSettings(int $userId): array
    {
        $row = DB::table('users')->where('id', $userId)->first([
            'full_name', 'email', 'username', 'phone_e164', 'country_code',
            'preferred_language', 'role', 'status', 'created_at', 'last_login_at',
        ]);

        return [$row ? [(array) $row] : [], null, $row ? 1 : 0];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function notifications(int $userId, int $offset): array
    {
        $query = DB::table('notification_jobs')
            ->where('user_id', $userId)
            ->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'id', 'channel', 'template_key', 'status', 'attempts', 'last_error', 'sent_at', 'created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: array, 2: int} */
    private function adminSummary(): array
    {
        $confirmedToday = DB::table('deposits')
            ->where('status', 'confirmed')
            ->whereNotNull('provider_verified_at')
            ->where('provider', '<>', 'admin_manual_ledger')
            ->whereDate('confirmed_at', now()->toDateString())
            ->count();

        $revenue = (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'system')
            ->where('la.account_code', 'manager_activation_revenue_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as total')
            ->value('total');

        $unrecognized = (int) DB::table('deposits as d')
            ->where('d.status', 'confirmed')
            ->whereNotNull('d.provider_verified_at')
            ->where('d.purpose', 'activation')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_transactions as t')
                    ->where('t.source_type', 'activation_deposit_revenue')
                    ->whereColumn('t.source_id', 'd.id');
            })
            ->sum('d.amount_xof');

        $metrics = [
            ['Paiements confirmés par un prestataire ce jour', (string) $confirmedToday],
            ['Recettes gérant comptabilisées', $this->money($revenue).' XOF'],
            ['Dépôts confirmés non comptabilisés', $this->money($unrecognized).' XOF'],
            ['Retraits à traiter', (string) DB::table('withdrawals')->whereIn('status', ['requested', 'reserved', 'approved', 'executing'])->count()],
            ['KYC à examiner', (string) DB::table('kyc_submissions')->where('status', 'submitted')->count()],
            ['Comptes actifs', (string) DB::table('users')->where('status', 'active')->where('role', 'investor')->count()],
        ];

        return [[], $metrics, 0];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminKyc(int $offset): array
    {
        $query = DB::table('kyc_submissions as k')
            ->join('users as u', 'u.id', '=', 'k.user_id')
            ->orderByDesc('k.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'k.id', 'u.full_name', 'u.email', 'k.country_code', 'k.document_type',
            'k.status', 'k.submitted_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminUsers(int $offset): array
    {
        $query = DB::table('users')->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'id', 'full_name', 'email', 'username', 'country_code', 'role', 'status', 'created_at', 'last_login_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminOrders(int $offset): array
    {
        $query = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('instruments as i', 'i.id', '=', 'o.instrument_id')
            ->orderByDesc('o.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'o.public_reference', 'u.full_name', 'i.symbol', 'o.side', 'o.order_type',
            'o.quantity', 'o.limit_price_xof', 'o.reference_price_xof', 'o.status',
            'o.broker_reference', 'o.created_at',
            DB::raw('(SELECT COALESCE(SUM(f.quantity), 0) FROM fills f WHERE f.order_id = o.id) as filled_quantity'),
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminDeposits(int $offset): array
    {
        $query = DB::table('deposits as d')->join('users as u', 'u.id', '=', 'd.user_id')->orderByDesc('d.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'd.public_reference', 'u.full_name', 'd.amount_xof', 'd.country_code',
            'd.provider', 'd.status', 'd.confirmed_at',
        ])->map(function ($row) {
            $row = (array) $row;

            if ($row['provider'] === 'admin_manual_ledger') {
                $row['provider'] = 'Écriture interne simulée';
                $row['status'] = 'simulation';
            }

            return $row;
        })->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminWithdrawals(?User $actor, int $offset): array
    {
        $withdrawals = DB::table('withdrawals as w')
            ->join('users as u', 'u.id', '=', 'w.user_id')
            ->get([
                'w.public_reference', 'u.full_name', 'w.amount_xof', 'w.amount_xaf',
                'w.destination_country', 'w.destination_operator', 'w.fee_bearer',
                'w.status', 'w.created_at',
            ])->map(fn ($row) => (array) $row + ['operation_kind' => 'client_withdrawal']);

        $operations = DB::table('admin_financial_operations as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->whereIn('o.operation_type', ['withdrawal', 'correction_withdrawal'])
            ->get(['o.public_reference', 'u.full_name', 'o.amount_xof', 'u.country_code', 'o.created_at'])
            ->map(fn ($row) => [
                'public_reference' => $row->public_reference,
                'full_name' => $row->full_name,
                'amount_xof' => $row->amount_xof,
                'amount_xaf' => $row->amount_xof,
                'destination_country' => $row->country_code,
                'destination_operator' => 'REGISTRE INTERNE',
                'fee_bearer' => 'undefined',
                'status' => 'ledger_only',
                'created_at' => $row->created_at,
                'operation_kind' => 'internal_ledger',
            ]);

        $all = $withdrawals->concat($operations);

        if ($actor !== null && in_array($actor->role, [Role::Admin, Role::SuperAdmin], true)) {
            $payouts = DB::table('manager_treasury_payouts')->get([
                'public_reference', 'amount_xof', 'destination_country', 'destination_phone_last4', 'status', 'created_at',
            ])->map(fn ($row) => [
                'public_reference' => $row->public_reference,
                'full_name' => 'Trésorerie gérant',
                'amount_xof' => $row->amount_xof,
                'amount_xaf' => $row->amount_xof,
                'destination_country' => $row->destination_country,
                'destination_operator' => 'Saspay B2C ••••'.$row->destination_phone_last4,
                'fee_bearer' => 'manager',
                'status' => $row->status,
                'created_at' => $row->created_at,
                'operation_kind' => 'manager_payout',
            ]);

            $all = $all->concat($payouts);
        }

        $all = $all->sortByDesc('created_at')->values();

        return [$all->slice($offset, self::PAGE_SIZE)->values()->all(), null, $all->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function contactRequests(int $offset): array
    {
        $query = DB::table('contact_requests as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.handled_by')
            ->orderByDesc('c.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'c.public_reference', 'c.full_name', 'c.email', 'c.phone_e164', 'c.category',
            'c.subject', 'c.status', 'u.username as handled_by', 'c.handled_at',
            'c.created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function adminLedger(int $offset): array
    {
        $query = DB::table('ledger_transactions as t')
            ->join('ledger_entries as le', 'le.transaction_id', '=', 't.id')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->orderByDesc('t.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            't.public_reference', 't.description', 't.currency', 'la.account_code',
            'le.debit_amount', 'le.credit_amount', 't.posted_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, DB::table('ledger_entries')->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function auditLogs(int $offset, bool $includeIp): array
    {
        $query = DB::table('audit_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.actor_user_id')
            ->orderByDesc('a.id');

        $columns = ['a.occurred_at', 'u.username', 'a.actor_role', 'a.action', 'a.target_type', 'a.target_id'];

        if ($includeIp) {
            $columns[] = 'a.ip_hash';
        }

        $columns = array_merge($columns, ['a.previous_hash', 'a.event_hash']);

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get($columns)->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: array, 2: int} */
    private function settingsList(int $offset, bool $withMetric = false): array
    {
        $query = DB::table('settings')
            ->where('setting_key', '<>', 'activation_deposit_xof')
            ->orderBy('setting_key');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'setting_key', 'setting_value', 'value_type', 'updated_at',
        ])->map(fn ($row) => (array) $row)->all();

        $metrics = null;

        if ($withMetric) {
            $metrics = [['Dépôt d’activation requis', $this->money(SettingsService::ACTIVATION_DEPOSIT_XOF).' XOF']];
        }

        return [$rows, $metrics ?? [], $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function staffList(int $offset): array
    {
        $query = DB::table('users')->whereIn('role', ['back_office', 'admin', 'super_admin'])->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'full_name', 'email', 'username', 'role', 'status', 'last_login_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function financialOperations(int $offset): array
    {
        $query = DB::table('admin_financial_operations as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('users as a', 'a.id', '=', 'o.actor_user_id')
            ->orderByDesc('o.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'o.public_reference', 'u.full_name', 'o.operation_type', 'o.deposit_purpose',
            'o.amount_xof', 'a.username as actor', 'o.reason', 'o.external_reference',
            'o.simulated', 'o.created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function financialUsers(int $offset): array
    {
        $query = DB::table('users')->where('role', 'investor')->where('status', '<>', 'suspended')->orderBy('full_name');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'id', 'full_name', 'email', 'status',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: array, 2: int} */
    private function superAdminSummary(): array
    {
        $revenue = (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'system')
            ->where('la.account_code', 'manager_activation_revenue_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as total')
            ->value('total');

        $unrecognized = (int) DB::table('deposits as d')
            ->where('d.status', 'confirmed')
            ->whereNotNull('d.provider_verified_at')
            ->where('d.purpose', 'activation')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_transactions as t')
                    ->where('t.source_type', 'activation_deposit_revenue')
                    ->whereColumn('t.source_id', 'd.id');
            })
            ->sum('d.amount_xof');

        $metrics = [
            ['Comptes clients', (string) DB::table('users')->where('role', 'investor')->count()],
            ['Recettes gérant comptabilisées', $this->money($revenue).' XOF'],
            ['Dépôts confirmés non comptabilisés', $this->money($unrecognized).' XOF'],
            ['Comptes administrateurs', (string) DB::table('users')->where('role', 'admin')->where('status', '<>', 'suspended')->count()],
            ['Opérations aujourd’hui', (string) DB::table('admin_financial_operations')->whereDate('created_at', now()->toDateString())->count()],
            ['Dossiers KYC à examiner', (string) DB::table('kyc_submissions')->where('status', 'submitted')->count()],
        ];

        return [[], $metrics, 0];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function superAdminUsers(int $offset): array
    {
        $query = DB::table('users')->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'id', 'full_name', 'email', 'country_code', 'role', 'status', 'created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function superAdminStaff(int $offset): array
    {
        $query = DB::table('users')->whereIn('role', ['back_office', 'admin', 'super_admin'])->orderByDesc('id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'id', 'full_name', 'email', 'username', 'role', 'status', 'last_login_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function permissions(int $offset): array
    {
        $query = DB::table('admin_permission_grants as g')
            ->join('users as u', 'u.id', '=', 'g.admin_user_id')
            ->orderByDesc('g.updated_at');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'g.id', 'g.admin_user_id', 'u.full_name as administrator', 'u.username', 'g.permission_code',
            'g.max_amount_xof', 'g.enabled', 'g.expires_at', 'g.created_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    /** @return array{0: array, 1: ?array, 2: int} */
    private function settingHistory(int $offset): array
    {
        $query = DB::table('setting_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.changed_by')
            ->orderByDesc('h.id');

        $rows = $query->clone()->offset($offset)->limit(self::PAGE_SIZE)->get([
            'h.setting_key', 'h.old_value', 'h.new_value', 'u.username as changed_by', 'h.reason', 'h.changed_at',
        ])->map(fn ($row) => (array) $row)->all();

        return [$rows, null, $query->count()];
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', ' ');
    }
}
