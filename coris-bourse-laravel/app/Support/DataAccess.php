<?php

namespace App\Support;

/**
 * Source unique du contrôle d'accès aux données du portail.
 *
 * - `VIEWS` associe chaque vue de l'endpoint `/api/v1/data` à la permission
 *   requise (`null` = donnée publique).
 * - `PAGE_VIEWS` associe chaque page rendue par Inertia à la vue qu'elle
 *   consomme, ce qui permet d'appliquer exactement la même permission au
 *   rendu de la page (coquille) et à ses données.
 */
final class DataAccess
{
    /** @var array<string, string|null> */
    public const VIEWS = [
        'market' => null,
        'investor.summary' => 'user.dashboard',
        'investor.kyc' => 'user.kyc.read',
        'investor.orders' => 'user.orders.read',
        'investor.portfolio' => 'user.portfolio.read',
        'investor.deposits' => 'user.deposits.read',
        'investor.withdrawals' => 'user.withdrawals.read',
        'investor.ledger' => 'user.ledger.read',
        'investor.settings' => 'user.settings.read',
        'notifications' => 'notifications.read',
        'admin.summary' => 'admin.dashboard.read',
        'admin.kyc' => 'admin.kyc.read',
        'admin.users' => 'admin.users.read',
        'admin.instruments' => 'admin.instruments.read',
        'admin.orders' => 'admin.orders.read',
        'admin.deposits' => 'admin.deposits.read',
        'admin.withdrawals' => 'admin.withdrawals.read',
        'admin.requests' => 'admin.requests.read',
        'admin.ledger' => 'admin.transactions.read',
        'admin.audit' => 'super.audit.read',
        'admin.settings' => 'super.settings.read',
        'admin.staff' => 'super.staff.read',
        'admin.financial_operations' => 'admin.financial_operations.read',
        'admin.financial_users' => 'admin.financial_operations.read',
        'super_admin.summary' => 'super.dashboard.read',
        'super_admin.users' => 'super.users.read',
        'super_admin.staff' => 'super.staff.read',
        'super_admin.permissions' => 'super.permissions.read',
        'super_admin.transactions' => 'super.finance.read',
        'super_admin.audit' => 'super.audit.read',
        'super_admin.settings' => 'super.settings.read',
        'super_admin.setting_history' => 'super.settings.read',
    ];

    /**
     * Page Inertia => vue de données équivalente.
     *
     * @var array<string, string>
     */
    public const PAGE_VIEWS = [
        'investor.dashboard' => 'investor.summary',
        'investor.kyc' => 'investor.kyc',
        'investor.market' => 'market',
        'investor.instrument' => 'market',
        'investor.orders' => 'investor.orders',
        'investor.portfolio' => 'investor.portfolio',
        'investor.deposits' => 'investor.deposits',
        'investor.withdrawals' => 'investor.withdrawals',
        'investor.ledger' => 'investor.ledger',
        'investor.settings' => 'investor.settings',
        'notifications' => 'notifications',
        'admin.dashboard' => 'admin.summary',
        'admin.kyc' => 'admin.kyc',
        'admin.users' => 'admin.users',
        'admin.instruments' => 'admin.instruments',
        'admin.orders' => 'admin.orders',
        'admin.deposits' => 'admin.deposits',
        'admin.withdrawals' => 'admin.withdrawals',
        'admin.requests' => 'admin.requests',
        'admin.ledger' => 'admin.ledger',
        'admin.audit' => 'admin.audit',
        'admin.settings' => 'admin.settings',
        'admin.staff' => 'admin.staff',
        'admin.transactions' => 'admin.financial_operations',
        'super_admin.dashboard' => 'super_admin.summary',
        'super_admin.users' => 'super_admin.users',
        'super_admin.staff' => 'super_admin.staff',
        'super_admin.permissions' => 'super_admin.permissions',
        'super_admin.transactions' => 'super_admin.transactions',
        'super_admin.audit' => 'super_admin.audit',
        'super_admin.settings' => 'super_admin.settings',
    ];

    public static function permissionForView(string $view): ?string
    {
        return self::VIEWS[$view] ?? null;
    }

    public static function permissionForPage(string $pageKey): ?string
    {
        $view = self::PAGE_VIEWS[$pageKey] ?? null;

        return $view === null ? null : self::permissionForView($view);
    }
}
