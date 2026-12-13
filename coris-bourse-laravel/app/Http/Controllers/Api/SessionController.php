<?php

namespace App\Http\Controllers\Api;

use App\Services\AuthService;
use App\Services\OtpService;
use App\Services\RateLimitService;
use App\Support\Crypto;
use App\Support\Totp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SessionController
{
    use ApiResponds;

    public function __construct(
        private readonly AuthService $auth,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'csrf' => $request->session()->token(),
                'authenticated' => false,
                'user' => null,
            ]);
        }

        return response()->json($this->auth->sessionPayload($request, $user));
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
            'totp_code' => ['nullable', 'string', 'max:6'],
        ]);

        $result = $this->auth->authenticate(
            $request,
            $data['identifier'],
            $data['password'],
            (string) ($data['totp_code'] ?? ''),
        );

        if (! empty($result['limited'])) {
            return response()->json([
                'error' => 'login_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        if (! empty($result['requires_totp'])) {
            return response()->json(['requires_totp' => true]);
        }

        if (! empty($result['totp_setup_required'])) {
            // Aucune session n'est ouverte : la réinitialisation du facteur
            // TOTP reste une opération explicite du super-administrateur.
            return response()->json([
                'error' => 'staff_totp_setup_required',
                'message' => 'Le compte du personnel doit être réinitialisé par le super-administrateur.',
            ], 403);
        }

        if (empty($result['ok']) || ! isset($result['user'])) {
            return response()->json([
                'error' => 'invalid_credentials',
                'message' => 'Identifiant, mot de passe ou code incorrect.',
            ], 401);
        }

        $user = $result['user'];

        return response()->json([
            'authenticated' => true,
            'role' => $user->role?->value,
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
            ],
            'redirect' => $user->role?->home(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request);

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'error' => 'authentication_required',
                'message' => 'Connecte-toi pour accéder à cette fonction.',
            ], 401);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'username' => $user->username,
                'role' => $user->role?->value,
                'status' => $user->status?->value,
            ],
        ]);
    }

    /**
     * Étape TOTP supplémentaire pour le personnel déjà enrôlé.
     */
    public function mfaVerify(Request $request, OtpService $otp): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            return response()->json([
                'error' => 'forbidden',
                'message' => 'Cette opération est réservée au personnel.',
            ], 403);
        }

        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);

        if (! $this->rateLimit->allow('mfa_verify', (string) $user->id, 10, 900, false)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $secret = Crypto::decrypt((string) $user->totp_secret_ciphertext);
        } catch (\Throwable) {
            return response()->json(['error' => 'mfa_unavailable', 'message' => 'Le facteur TOTP est indisponible.'], 503);
        }

        if (! Totp::verify($secret, $data['code'])) {
            $this->auth->recordFailedLogin($user);

            return response()->json(['error' => 'invalid_totp', 'message' => 'Code TOTP invalide ou expiré.'], 401);
        }

        $request->session()->put('mfa_verified_at', time());

        return response()->json(['ok' => true, 'mfa_verified' => true]);
    }

    public function mfaStart(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            return response()->json(['error' => 'forbidden', 'message' => 'Cette opération est réservée au personnel.'], 403);
        }

        if ($user->totp_enabled) {
            return response()->json(['error' => 'mfa_already_enabled', 'message' => 'Le TOTP est déjà activé.'], 409);
        }

        $secret = Totp::generateSecret();
        $factorId = (string) Str::uuid();

        $request->session()->put('mfa_setup_secret', $secret);
        $request->session()->put('mfa_setup_factor', $factorId);

        return response()->json([
            'factor_id' => $factorId,
            'secret' => $secret,
            'totp_uri' => Totp::provisioningUri($secret, $user->email),
            'qr_code' => Totp::qrCodeDataUri(Totp::provisioningUri($secret, $user->email)),
        ]);
    }

    public function mfaSetupVerify(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            return response()->json(['error' => 'forbidden', 'message' => 'Cette opération est réservée au personnel.'], 403);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'factor_id' => ['nullable', 'uuid'],
        ]);
        $secret = (string) $request->session()->pull('mfa_setup_secret', '');
        $factorId = (string) $request->session()->pull('mfa_setup_factor', '');

        if ($factorId !== '' && isset($data['factor_id']) && ! hash_equals($factorId, (string) $data['factor_id'])) {
            return response()->json(['error' => 'invalid_totp_factor', 'message' => 'La configuration TOTP a expiré. Recommence.'], 422);
        }

        if ($secret === '' || ! Totp::verify($secret, $data['code'])) {
            return response()->json(['error' => 'invalid_totp', 'message' => 'Code TOTP invalide ou expiré.'], 422);
        }

        $user->forceFill([
            'totp_secret_ciphertext' => Crypto::encrypt($secret),
            'totp_enabled' => true,
            'totp_confirmed_at' => now(),
        ])->save();

        $request->session()->put('mfa_verified_at', time());

        return response()->json(['ok' => true, 'mfa_verified' => true]);
    }
}
