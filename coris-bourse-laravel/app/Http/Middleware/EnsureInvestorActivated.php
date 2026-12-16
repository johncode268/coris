<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInvestorActivated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isInvestor() || $user->hasCompletedActivation()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'activation_required',
                'message' => 'Confirmez votre dépôt d’activation avant d’accéder à cette fonction.',
                'activation_url' => route('investor.activation'),
            ], 403);
        }

        return redirect()->route('investor.activation');
    }
}
