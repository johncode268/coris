<?php

namespace App\Http\Controllers\Api;

use App\Services\DataViewService;
use App\Services\RateLimitService;
use App\Services\RbacService;
use App\Support\DataAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataController
{
    public function __construct(
        private readonly DataViewService $views,
        private readonly RbacService $rbac,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $view = strtolower((string) $request->query('view', ''));

        if (! array_key_exists($view, DataAccess::VIEWS)) {
            return response()->json([
                'error' => 'view_not_found',
                'message' => 'Cette vue de données n’existe pas.',
            ], 404);
        }

        if (! $this->rateLimit->allow('data-view', $view, 240, 60)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Trop de demandes. Réessaie dans une minute.',
            ], 429);
        }

        $user = $request->user();
        $permission = DataAccess::permissionForView($view);

        if ($permission !== null) {
            if (! $user) {
                return response()->json([
                    'error' => 'authentication_required',
                    'message' => 'Connecte-toi pour accéder à cette vue.',
                ], 401);
            }

            if (! $this->rbac->hasPermission($user, $permission)) {
                return response()->json([
                    'error' => 'permission_denied',
                    'message' => 'Cette vue n’est pas autorisée pour ce rôle.',
                ], 403);
            }
        }

        // Les vues d'administration contiennent des données personnelles :
        // une élévation TOTP récente est exigée, comme pour les écritures.
        if ($user !== null && $user->isStaff() && preg_match('/^(admin|super_admin)\./', $view) === 1) {
            $verifiedAt = (int) $request->session()->get('mfa_verified_at', 0);
            $lifetime = (int) config('coris.session.mfa_lifetime_minutes', 15) * 60;

            if ($verifiedAt <= 0 || (time() - $verifiedAt) > $lifetime) {
                return response()->json([
                    'error' => 'mfa_required',
                    'message' => 'Vérifie ton code TOTP avant de consulter les données d’administration.',
                ], 403);
            }
        }

        $page = (int) $request->query('page', 1);

        return response()->json($this->views->fetch($view, $user, $page));
    }
}
