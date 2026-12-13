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
            'requiresTotp' => (bool) $request->session()->get('login_requires_totp', false),
            'identifier' => (string) $request->session()->get('login_identifier', ''),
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

        if (! empty($result['requires_totp'])) {
            $request->session()->put('login_requires_totp', true);
            $request->session()->put('login_identifier', (string) $request->input('identifier'));

            return redirect()
                ->route('login')
                ->with('status', 'Saisis le code à 6 chiffres de ton application d’authentification.');
        }

        if (! empty($result['totp_setup_required'])) {
            throw ValidationException::withMessages([
                'identifier' => 'Ce compte du personnel doit faire réinitialiser son facteur TOTP par le super-administrateur.',
            ]);
        }

        if (empty($result['ok']) || ! isset($result['user'])) {
            throw ValidationException::withMessages([
                'identifier' => 'Identifiant, mot de passe ou code TOTP incorrect.',
            ]);
        }

        $request->session()->forget(['login_requires_totp', 'login_identifier']);

        return redirect()->intended($result['user']->role?->home() ?? '/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return redirect()->route('home')->with('status', 'Vous êtes déconnecté.');
    }
}
