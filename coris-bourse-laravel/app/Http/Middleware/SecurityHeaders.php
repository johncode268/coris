<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cache-Control', 'no-store, private');

        if ($request->isMethod('GET') && ! $request->is('api/*') && ! $request->is('storage/*')) {
            // Le serveur Vite injecte un script inline de rafraîchissement et
            // utilise une websocket en développement. En production, seuls les
            // bundles compilés servis depuis /build sont autorisés.
            $script = app()->environment('local', 'testing')
                ? "'self' 'unsafe-inline' 'unsafe-eval'"
                : "'self'";

            $connect = app()->environment('local', 'testing')
                ? "'self' ws: http: https:"
                : "'self'";

            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; base-uri 'self'; connect-src {$connect}; font-src 'self'; "
                ."form-action 'self'; frame-ancestors 'none'; img-src 'self' data:; "
                ."media-src 'self' blob:; "
                ."object-src 'none'; script-src {$script}; style-src 'self' 'unsafe-inline'"
            );
        }

        return $response;
    }
}
