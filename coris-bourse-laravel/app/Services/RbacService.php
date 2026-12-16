<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;

class RbacService
{
    /** @return list<string> */
    public function permissionsForRole(Role $role): array
    {
        $common = [
            'user.dashboard', 'user.kyc.read', 'user.kyc.submit', 'user.market.read',
            'user.orders.read', 'user.orders.submit', 'user.portfolio.read',
            'user.deposits.read', 'user.deposits.start', 'user.withdrawals.read',
            'user.ledger.read', 'user.settings.read', 'notifications.read',
        ];

        $staff = [
            'admin.dashboard.read', 'admin.users.read', 'admin.kyc.read',
            'admin.kyc.review', 'admin.instruments.read', 'admin.orders.read',
            'admin.deposits.read', 'admin.withdrawals.read', 'admin.requests.manage',
            'admin.requests.read', 'notifications.read',
        ];

        return match ($role) {
            Role::Investor => $common,
            Role::BackOffice => $staff,
            Role::Admin => [
                ...$staff,
                'admin.transactions.read',
                'admin.users.profile.read',
                'admin.financial_operations.read',
                'admin.withdrawals.approve',
                'admin.withdrawals.execute',
            ],
            Role::SuperAdmin => ['*'],
        };
    }

    /**
     * Liste des permissions effectives, utilisée pour l'affichage du menu.
     * Le contrôle d'accès réel reste `hasPermission()`.
     *
     * @return list<string>
     */
    public function permissionsFor(User $user): array
    {
        $role = $user->role;

        if (! $role instanceof Role) {
            return [];
        }

        if ($role === Role::Investor && ! $user->hasCompletedActivation()) {
            return [];
        }

        if ($role === Role::SuperAdmin) {
            return ['*'];
        }

        $permissions = $this->permissionsForRole($role);

        if ($role === Role::Admin) {
            $grants = $user->permissionGrants()
                ->where('enabled', true)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->pluck('permission_code');

            foreach ($grants as $code) {
                if (is_string($code) && ! in_array($code, $permissions, true)) {
                    $permissions[] = $code;
                }
            }
        }

        return array_values(array_unique($permissions));
    }

    public function hasPermission(User $user, string $permission): bool
    {
        $role = $user->role;

        if (! $role instanceof Role) {
            return false;
        }

        if ($role === Role::Investor && ! $user->hasCompletedActivation()) {
            return false;
        }

        if ($role === Role::SuperAdmin) {
            return true;
        }

        if (in_array($permission, $this->permissionsForRole($role), true)) {
            return true;
        }

        if ($role !== Role::Admin) {
            return false;
        }

        $grant = $user->permissionGrants()
            ->where('permission_code', $permission)
            ->where('enabled', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        if (! $grant) {
            return false;
        }

        if (str_starts_with($permission, 'admin.financial.')) {
            return $grant->max_amount_xof !== null && $grant->max_amount_xof > 0;
        }

        return true;
    }

    public function amountLimit(User $user, string $permission): ?int
    {
        if ($user->role === Role::SuperAdmin) {
            return null;
        }

        $limit = $user->permissionGrants()
            ->where('permission_code', $permission)
            ->where('enabled', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->value('max_amount_xof');

        return $limit === null ? null : (int) $limit;
    }
}
