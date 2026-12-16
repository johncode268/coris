<?php

namespace App\Http\Controllers\Api;

use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController
{
    use ApiResponds;

    public function __construct(private readonly AuthService $auth) {}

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
        ]);

        $result = $this->auth->authenticate(
            $request,
            $data['identifier'],
            $data['password'],
        );

        if (! empty($result['limited'])) {
            return response()->json([
                'error' => 'login_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        if (empty($result['ok']) || ! isset($result['user'])) {
            return response()->json([
                'error' => 'invalid_credentials',
                'message' => 'Identifiant ou mot de passe incorrect.',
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
}
