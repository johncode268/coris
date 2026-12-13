<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reproduit le contrôle de session applicatif historique :
 * jeton de session haché, inactivité, expiration et révocation côté base.
 */
class EnsureActiveUserSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $tokenHash = (string) $request->session()->get('db_session_token_hash', '');

        if ($tokenHash === '') {
            return $this->expire($request);
        }

        $session = UserSession::query()
            ->where('user_id', $user->id)
            ->where('session_token_hash', $tokenHash)
            ->first();

        if (! $session || $session->revoked_at !== null) {
            return $this->expire($request);
        }

        $idleMinutes = $user->isStaff()
            ? (int) config('coris.session.staff_idle_minutes', 15)
            : (int) config('coris.session.investor_idle_minutes', 60);

        $expired = $session->expires_at?->isPast()
            || $session->last_activity_at === null
            || $session->last_activity_at->lt(now()->subMinutes($idleMinutes));

        if ($expired || $user->status?->value === 'suspended') {
            $session->forceFill(['revoked_at' => now()])->save();

            return $this->expire($request);
        }

        $session->forceFill([
            'last_activity_at' => now(),
            'expires_at' => now()->addMinutes($idleMinutes),
        ])->save();

        return $next($request);
    }

    private function expire(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'authentication_required',
                'message' => 'Ta session a expiré. Reconnecte-toi.',
            ], 401);
        }

        return redirect()->route('login');
    }
}
