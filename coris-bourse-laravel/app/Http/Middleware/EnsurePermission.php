<?php

namespace App\Http\Middleware;

use App\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function __construct(private readonly RbacService $rbac) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'error' => 'authentication_required',
                'message' => 'Connecte-toi pour accéder à cette fonction.',
            ], 401);
        }

        if (! $this->rbac->hasPermission($user, $permission)) {
            return response()->json([
                'error' => 'permission_denied',
                'message' => 'Cette opération n’est pas autorisée pour ce rôle.',
            ], 403);
        }

        return $next($request);
    }
}
