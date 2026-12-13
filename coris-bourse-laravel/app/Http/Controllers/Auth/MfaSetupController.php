<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MfaSetupController extends Controller
{
    public function __construct(private readonly SessionController $session) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $response = $this->session->mfaStart($request);
        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return redirect()->route('home')->with(
                'error',
                (string) ($payload['message'] ?? 'La configuration TOTP est indisponible.'),
            );
        }

        return Inertia::render('Auth/MfaSetup', [
            'qrCode' => (string) ($payload['qr_code'] ?? ''),
            'secret' => (string) ($payload['secret'] ?? ''),
            'totpUri' => (string) ($payload['totp_uri'] ?? ''),
            'factorId' => (string) ($payload['factor_id'] ?? ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->session->mfaSetupVerify($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'code' => (string) ($payload['message'] ?? 'Code TOTP invalide ou expiré.'),
            ]);
        }

        return redirect()
            ->route('home')
            ->with('status', 'Le facteur TOTP est activé. Conserve précieusement ton application d’authentification.');
    }
}
