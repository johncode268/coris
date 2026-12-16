<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function __construct(private readonly RegistrationController $registration) {}

    public function requestForm(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $response = $this->registration->requestPasswordReset($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'identifier' => (string) ($payload['message'] ?? 'La demande n’a pas pu être enregistrée.'),
            ]);
        }

        return redirect()
            ->route('password.request')
            ->with('status', 'Si un compte correspond, un lien de réinitialisation a été envoyé par e-mail.');
    }

    public function resetForm(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed'],
            'password_confirmation' => ['required', 'same:password'],
        ]);

        $response = $this->registration->resetPassword($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'password' => (string) ($payload['message'] ?? 'Le lien est invalide ou expiré.'),
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Mot de passe modifié. Tu peux te connecter.');
    }
}
