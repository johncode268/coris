<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige une élévation MFA récente (équivalent AAL2) pour le personnel.
 * Les investisseurs ne sont pas concernés.
 */
class EnsureMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->deny($request, 401, 'authentication_required', 'Connecte-toi pour accéder à cette fonction.');
        }

        if (! $user->isStaff()) {
            return $next($request);
        }

        $verifiedAt = (int) $request->session()->get('mfa_verified_at', 0);
        $lifetime = (int) config('coris.session.mfa_lifetime_minutes', 15) * 60;

        if ($verifiedAt <= 0 || (time() - $verifiedAt) > $lifetime) {
            return $this->deny(
                $request,
                403,
                'mfa_required',
                'Vérifie ton code TOTP avant de traiter une opération sensible.'
            );
        }

        return $next($request);
    }

    private function deny(Request $request, int $status, string $error, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['error' => $error, 'message' => $message], $status);
        }

        return redirect()->route('mfa.setup')->withErrors(['mfa' => $message]);
    }
}
