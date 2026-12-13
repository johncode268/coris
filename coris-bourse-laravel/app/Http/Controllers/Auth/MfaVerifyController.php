<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MfaVerifyController extends Controller
{
    public function __construct(private readonly SessionController $session) {}

    public function show(Request $request): Response
    {
        return Inertia::render('Auth/MfaVerify', [
            'redirect' => $this->safeRedirect((string) $request->query('redirect', '')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->session->mfaVerify($request, app(OtpService::class));

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'code' => (string) ($payload['message'] ?? 'Code TOTP invalide ou expiré.'),
            ]);
        }

        $target = $this->safeRedirect((string) $request->input('redirect', ''));

        return $target !== ''
            ? redirect($target)->with('status', 'Vérification TOTP réussie.')
            : redirect()->route('home');
    }

    private function safeRedirect(string $candidate): string
    {
        if ($candidate === '' || ! str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
            return '';
        }

        return $candidate;
    }
}
