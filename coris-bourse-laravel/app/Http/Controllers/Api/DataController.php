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

            if ($user->isInvestor() && ! $user->hasCompletedActivation()) {
                return response()->json([
                    'error' => 'activation_required',
                    'message' => 'Confirmez votre dépôt d’activation avant d’accéder à cette fonction.',
                    'activation_url' => route('investor.activation'),
                ], 403);
            }

            if (! $this->rbac->hasPermission($user, $permission)) {
                return response()->json([
                    'error' => 'permission_denied',
                    'message' => 'Cette vue n’est pas autorisée pour ce rôle.',
                ], 403);
            }
        }

        // Les vues d'administration contiennent des données personnelles :
        // l'accès est réservé au personnel dont la session applicative est
        // active (contrôlée par EnsureActiveUserSession) et dont la permission
        // a été vérifiée ci-dessus.
        $page = (int) $request->query('page', 1);

        return response()->json($this->views->fetch($view, $user, $page));
    }
}
