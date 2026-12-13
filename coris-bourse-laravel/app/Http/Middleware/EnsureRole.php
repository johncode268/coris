<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->deny($request, 401, 'authentication_required', 'Connecte-toi pour accéder à cette fonction.');
        }

        $role = $user->role?->value;

        if (! in_array($role, $roles, true)) {
            return $this->deny($request, 403, 'forbidden', 'Ce rôle ne permet pas cette action.');
        }

        return $next($request);
    }

    private function deny(Request $request, int $status, string $error, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['error' => $error, 'message' => $message], $status);
        }

        return $status === 401
            ? redirect()->route('login')
            : redirect()->route('login')->withErrors(['access' => $message]);
    }
}
