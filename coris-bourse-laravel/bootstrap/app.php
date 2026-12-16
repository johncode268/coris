<?php

use App\Http\Middleware\EnsureActiveUserSession;
use App\Http\Middleware\EnsureInvestorActivated;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
            'session.active' => EnsureActiveUserSession::class,
            'investor.activated' => EnsureInvestorActivated::class,
        ]);

        // All API routes that rely on the browser session live in routes/web.php
        // so they inherit the session + CSRF middleware. Only provider callbacks
        // and stateless health checks are registered in routes/api.php.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            EnsureActiveUserSession::class,
            SecurityHeaders::class,
        ]);

        // Breeze : les invités vont vers l'écran de connexion Inertia et les
        // utilisateurs déjà connectés sont renvoyés vers l'accueil de leur rôle.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->role?->home() ?? '/',
        );

        // Les webhooks prestataire vivent dans routes/api.php : ce groupe est
        // sans session et sans jeton CSRF. Aucune exception CSRF n'est donc
        // nécessaire ici.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
            } else {
                $status = 500;
            }

            if ($e instanceof ValidationException) {
                $status = 422;
            }

            if ($e instanceof TokenMismatchException) {
                $status = 419;
            }

            $messages = [
                400 => ['invalid_request', 'La demande reçue est invalide.'],
                401 => ['authentication_required', 'Une authentification est nécessaire.'],
                403 => ['forbidden', 'Cette opération n’est pas autorisée.'],
                404 => ['not_found', 'La ressource demandée est introuvable.'],
                405 => ['method_not_allowed', 'Méthode HTTP non autorisée.'],
                409 => ['conflict', 'L’état actuel ne permet pas cette opération.'],
                419 => ['csrf_invalid', 'La session du formulaire a expiré. Recharge la page et réessaie.'],
                422 => ['validation_failed', 'Les données fournies sont invalides.'],
                429 => ['rate_limited', 'Trop de tentatives. Réessaie plus tard.'],
                503 => ['service_unavailable', 'Le service est momentanément indisponible.'],
            ];

            [$error, $message] = $messages[$status] ?? ['service_unavailable', 'Le service est momentanément indisponible.'];

            $payload = ['error' => $error, 'message' => $message];

            if ($e instanceof ValidationException) {
                $payload['errors'] = $e->errors();
            }

            if (config('app.debug') && $status >= 500) {
                $payload['debug'] = $e->getMessage();
            }

            return response()->json($payload, $status);
        });
    })
    ->create();
