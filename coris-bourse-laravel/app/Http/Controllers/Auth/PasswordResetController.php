<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use App\Models\User;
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
            ->route('password.reset')
            ->with('status', 'Si un compte correspond, un code de vérification vient d’être envoyé.');
    }

    public function resetForm(Request $request): Response
    {
        $userId = (int) $request->session()->get('password_reset_user_id', 0);
        $user = $userId > 0 ? User::query()->find($userId) : null;
        $channel = (string) $request->session()->get('password_reset_channel', 'email');

        return Inertia::render('Auth/ResetPassword', [
            'destination' => $user === null
                ? 'votre compte'
                : $this->maskDestination($channel === 'email' ? (string) $user->email : (string) $user->phone_e164),
            'channel' => $channel,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'password_confirmation' => ['required', 'same:password'],
        ]);

        $response = $this->registration->resetPassword($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'code' => (string) ($payload['message'] ?? 'Le code est invalide ou expiré.'),
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Mot de passe modifié. Tu peux te connecter.');
    }

    private function maskDestination(string $destination): string
    {
        if ($destination === '') {
            return 'votre compte';
        }

        if (str_contains($destination, '@')) {
            [$name, $domain] = explode('@', $destination, 2);

            return mb_substr($name, 0, 2).'•••@'.$domain;
        }

        return mb_substr($destination, 0, 4).'•••'.mb_substr($destination, -2);
    }
}
