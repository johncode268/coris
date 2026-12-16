<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
            'googleEnabled' => $this->googleEnabled(),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $result = $request->authenticate();

        if (! empty($result['limited'])) {
            throw ValidationException::withMessages([
                'identifier' => 'Trop de tentatives de connexion. Réessaie dans quelques minutes.',
            ]);
        }

        if (empty($result['ok']) || ! isset($result['user'])) {
            throw ValidationException::withMessages([
                'identifier' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        $user = $result['user'];

        if ($user->isInvestor() && ! $user->hasCompletedActivation()) {
            return redirect()->route('investor.activation');
        }

        return redirect()->intended($user->role?->home() ?? '/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return redirect()->route('home')->with('status', 'Vous êtes déconnecté.');
    }

    private function googleEnabled(): bool
    {
        return (string) config('services.google.client_id', '') !== ''
            && (string) config('services.google.client_secret', '') !== '';
    }
}
