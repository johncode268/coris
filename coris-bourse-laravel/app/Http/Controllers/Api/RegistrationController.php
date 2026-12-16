<?php

namespace App\Http\Controllers\Api;

use App\Models\Account;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\RateLimitService;
use App\Support\Crypto;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class RegistrationController
{
    use ApiResponds;

    public function __construct(
        private readonly RateLimitService $rateLimit,
        private readonly AuthService $auth,
        private readonly AuditService $audit,
    ) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
            'country_code' => ['required', 'string', 'in:'.implode(',', config('coris.countries'))],
            'locale' => ['required', 'string', 'in:fr,en'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
            'terms_accepted' => ['accepted'],
        ], [
            'terms_accepted.accepted' => 'Vous devez accepter les conditions et la politique de confidentialité pour créer un compte.',
        ]);

        $email = strtolower(trim($data['email']));
        $phone = preg_replace('/[\s().-]/', '', $data['phone']);
        $emailHash = Crypto::hmac($email);

        if (! $this->rateLimit->allow('register_destination', $emailHash, 5, 3600)
            || ! $this->rateLimit->allow('register_ip', 'all', 10, 3600)) {
            return response()->json([
                'error' => 'registration_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $user = DB::transaction(function () use ($data, $email, $phone) {
                $user = User::query()->create([
                    'full_name' => trim($data['full_name']),
                    'email' => $email,
                    'phone_e164' => $phone,
                    'country_code' => strtoupper($data['country_code']),
                    'preferred_language' => $data['locale'],
                    'password' => Hash::make($data['password']),
                    'role' => 'investor',
                    'status' => 'created',
                ]);

                Account::query()->create([
                    'user_id' => $user->id,
                    'status' => 'pending',
                ]);

                $this->audit->record(
                    'auth.registration_completed',
                    'user',
                    $user->id,
                    null,
                    ['role' => 'investor'],
                    $user->id,
                    'investor',
                );

                return $user;
            });
        } catch (QueryException $error) {
            if ((string) $error->getCode() === '23000') {
                return response()->json([
                    'error' => 'account_already_exists',
                    'message' => 'Un compte utilise déjà ces coordonnées. Connecte-toi ou demande une réinitialisation.',
                ], 409);
            }

            report($error);

            return response()->json([
                'error' => 'registration_unavailable',
                'message' => 'La création du compte est momentanément indisponible.',
            ], 503);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'registration_unavailable',
                'message' => 'La création du compte est momentanément indisponible.',
            ], 503);
        }

        return response()->json([
            'registered' => true,
            'message' => 'Votre compte est créé. Connectez-vous pour commencer son activation.',
        ], 201);
    }

    public function requestPasswordReset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);

        $email = strtolower(trim($data['email']));
        $emailHash = Crypto::hmac($email);

        if (! $this->rateLimit->allow('password_reset_request_destination', $emailHash, 5, 3600)
            || ! $this->rateLimit->allow('password_reset_request_ip', 'all', 12, 3600)) {
            return response()->json([
                'error' => 'request_rate_limited',
                'message' => 'Trop de demandes. Réessaie plus tard.',
            ], 429);
        }

        try {
            Password::sendResetLink(['email' => $email]);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'reset_unavailable',
                'message' => 'La demande de réinitialisation est momentanément indisponible.',
            ], 503);
        }

        return response()->json([
            'request_accepted' => true,
            'message' => 'Si un compte correspond, un lien de réinitialisation a été envoyé par e-mail.',
        ], 202);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        $email = strtolower(trim($data['email']));
        $emailHash = Crypto::hmac($email);

        if (! $this->rateLimit->allow('password_reset_confirm_destination', $emailHash, 10, 900)
            || ! $this->rateLimit->allow('password_reset_confirm_ip', 'all', 30, 900)) {
            return response()->json([
                'error' => 'request_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $status = Password::reset(
                [
                    'email' => $email,
                    'token' => $data['token'],
                    'password' => $data['password'],
                    'password_confirmation' => $request->input('password_confirmation'),
                ],
                function (User $user, string $password): void {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                        'failed_login_count' => 0,
                        'locked_until' => null,
                    ])->save();

                    $this->auth->revokeAllSessions($user->id);

                    $this->audit->record(
                        'auth.password_reset',
                        'user',
                        $user->id,
                        null,
                        ['password_reset' => true],
                        $user->id,
                        $user->role?->value,
                    );

                    event(new PasswordReset($user));
                },
            );
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'reset_unavailable',
                'message' => 'La réinitialisation est momentanément indisponible.',
            ], 503);
        }

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'error' => 'invalid_reset',
                'message' => 'Le lien est invalide ou expiré. Recommence la réinitialisation.',
            ], 422);
        }

        return response()->json(['password_changed' => true]);
    }
}
