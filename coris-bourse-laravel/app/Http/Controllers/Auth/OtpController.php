<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OtpController extends Controller
{
    public function __construct(private readonly RegistrationController $registration) {}

    public function show(Request $request): Response|RedirectResponse
    {
        if ((int) $request->session()->get('pending_otp_user_id', 0) <= 0) {
            return redirect()->route('register')->with('status', 'Commence par créer ton compte.');
        }

        return Inertia::render('Auth/Otp', [
            'channel' => (string) $request->session()->get('pending_otp_channel', 'email'),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->registration->verifyOtp($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'code' => (string) ($payload['message'] ?? 'Code invalide ou expiré.'),
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Ton adresse est vérifiée. Tu peux te connecter.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $response = $this->registration->resendOtp($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'code' => (string) ($payload['message'] ?? 'Le code n’a pas pu être renvoyé.'),
            ]);
        }

        return redirect()->route('otp.show')->with('status', 'Un nouveau code vient d’être envoyé.');
    }
}
