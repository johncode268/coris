<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\ProfileService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ApiResponds;

    public function __construct(
        private readonly ProfileService $profiles,
        private readonly RateLimitService $rateLimit,
    ) {}

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:160'],
            'preferred_language' => ['required', 'string', 'in:fr,en'],
        ]);

        try {
            $user = $this->profiles->update(
                $request->user(),
                (string) $data['full_name'],
                (string) $data['preferred_language'],
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            return $this->unexpected($error);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Profil mis à jour.',
            'profile' => $this->payload($user),
        ]);
    }

    public function requestPhoneChange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone_e164' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
        ]);

        $user = $request->user();

        if (! $this->rateLimit->allow('profile_phone_change', (string) $user->id, 3, 3600)) {
            return response()->json([
                'error' => 'profile_phone_rate_limited',
                'message' => 'Trop de demandes de changement de numéro. Réessaie plus tard.',
            ], 429);
        }

        try {
            $this->profiles->requestPhoneChange($user, (string) $data['phone_e164']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            return $this->unexpected($error);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Un code de vérification a été envoyé au nouveau numéro.',
        ], 202);
    }

    public function confirmPhoneChange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone_e164' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        if (! $this->rateLimit->allow('profile_phone_confirm', (string) $request->user()->id, 10, 900)) {
            return response()->json([
                'error' => 'profile_phone_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $user = $this->profiles->confirmPhoneChange(
                $request->user(),
                (string) $data['phone_e164'],
                (string) $data['code'],
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            return $this->unexpected($error);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Numéro de téléphone mis à jour.',
            'profile' => $this->payload($user),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        if (! $this->rateLimit->allow('profile_password_change', (string) $request->user()->id, 5, 3600)) {
            return response()->json([
                'error' => 'profile_password_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $this->profiles->changePassword(
                $request->user(),
                (string) $data['current_password'],
                (string) $data['password'],
                (string) $request->session()->get('db_session_token_hash', ''),
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            return $this->unexpected($error);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Mot de passe modifié. Les autres sessions ont été révoquées.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(User $user): array
    {
        return [
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone_e164' => $user->phone_e164,
            'preferred_language' => $user->preferred_language,
        ];
    }

    private function unexpected(\Throwable $error): JsonResponse
    {
        report($error);

        return response()->json([
            'error' => 'profile_update_failed',
            'message' => 'Le profil n’a pas pu être mis à jour.',
        ], 503);
    }
}
