<?php

namespace App\Http\Controllers\Api;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\Account;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Services\RateLimitService;
use App\Support\Crypto;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class RegistrationController
{
    use ApiResponds;

    public function __construct(
        private readonly OtpService $otp,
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
            'channel' => ['required', 'string', 'in:email,sms,whatsapp'],
            'locale' => ['required', 'string', 'in:fr,en'],
            'password' => ['required', 'string', new StrongPassword],
            'terms_accepted' => ['accepted'],
        ]);

        $email = strtolower(trim($data['email']));
        $phone = preg_replace('/[\s().-]/', '', $data['phone']);
        $channel = OtpChannel::from($data['channel']);
        $locale = $data['locale'];

        if (! $this->otp->isAvailable($channel)) {
            return response()->json([
                'error' => 'delivery_unavailable',
                'message' => 'Le service d’envoi de codes n’est pas configuré. Aucun compte n’a été créé.',
            ], 503);
        }

        $destination = $channel === OtpChannel::Email ? $email : $phone;
        $destinationHash = Crypto::hmac(strtolower($destination));

        if (! $this->rateLimit->allow('register_destination', $destinationHash, 5, 3600)
            || ! $this->rateLimit->allow('register_ip', 'all', 10, 3600)) {
            return response()->json([
                'error' => 'registration_rate_limited',
                'message' => 'Trop de tentatives. Réessaie plus tard.',
            ], 429);
        }

        try {
            $user = DB::transaction(function () use ($data, $email, $phone, $locale, $channel, $destination) {
                $user = User::query()->create([
                    'full_name' => trim($data['full_name']),
                    'email' => $email,
                    'phone_e164' => $phone,
                    'country_code' => strtoupper($data['country_code']),
                    'preferred_language' => $locale,
                    'password' => Hash::make($data['password']),
                    'role' => 'investor',
                    'status' => 'created',
                ]);

                $this->otp->issue($user, $destination, $channel, OtpPurpose::ContactVerification, $locale);

                $this->audit->record(
                    'auth.registration_requested',
                    'user',
                    $user->id,
                    null,
                    ['channel' => $channel->value],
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
                'message' => 'La création du compte est momentanément indisponible. Aucun compte n’a été créé.',
            ], 503);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'delivery_unavailable',
                'message' => 'Le code n’a pas pu être envoyé. Vérifie le service choisi puis réessaie. Aucun compte n’a été créé.',
            ], 503);
        }

        $request->session()->put('pending_otp_user_id', $user->id);
        $request->session()->put('pending_otp_channel', $channel->value);

        return response()->json([
            'otp_pending' => true,
            'message' => 'Un code de vérification a été envoyé.',
        ], 202);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'purpose' => ['required', 'string', 'in:contact_verification'],
        ]);

        $userId = (int) $request->session()->get('pending_otp_user_id', 0);
        $channel = (string) $request->session()->get('pending_otp_channel', '');

        if ($userId <= 0 || OtpChannel::tryFrom($channel) === null) {
            return response()->json([
                'error' => 'otp_context_missing',
                'message' => 'La demande de vérification a expiré. Recommence l’inscription.',
            ], 400);
        }

        try {
            $verified = DB::transaction(function () use ($userId, $channel, $data) {
                $user = User::query()->whereKey($userId)->where('status', 'created')->lockForUpdate()->first();

                if (! $user) {
                    return null;
                }

                $destination = $channel === 'email' ? (string) $user->email : (string) $user->phone_e164;
                $channelEnum = OtpChannel::from($channel);

                if (! $this->verifyWithRateLimits($user, $destination, $channelEnum, OtpPurpose::ContactVerification, $data['code'])) {
                    return null;
                }

                $user->forceFill([
                    'status' => 'contact_verified',
                    'contact_verified_at' => now(),
                ])->save();

                Account::query()->firstOrCreate(
                    ['user_id' => $user->id],
                    ['status' => 'pending'],
                );

                $this->audit->record(
                    'auth.contact_verified',
                    'user',
                    $user->id,
                    ['status' => 'created'],
                    ['status' => 'contact_verified'],
                    $user->id,
                    'investor',
                );

                return $user;
            });
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'verification_unavailable',
                'message' => 'La vérification est momentanément indisponible.',
            ], 503);
        }

        if (! $verified) {
            return response()->json([
                'error' => 'otp_invalid',
                'message' => 'Code invalide, expiré ou déjà utilisé.',
            ], 422);
        }

        $request->session()->forget(['pending_otp_user_id', 'pending_otp_channel']);

        return response()->json(['verified' => true, 'redirect' => 'login.html']);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['purpose' => ['required', 'string', 'in:contact_verification']]);

        $userId = (int) $request->session()->get('pending_otp_user_id', 0);
        $channel = OtpChannel::tryFrom((string) $request->session()->get('pending_otp_channel', ''));

        if ($userId <= 0 || $channel === null) {
            return response()->json([
                'error' => 'otp_context_missing',
                'message' => 'La demande de vérification a expiré. Recommence l’inscription.',
            ], 400);
        }

        if (! $this->otp->isAvailable($channel)) {
            return response()->json([
                'error' => 'delivery_unavailable',
                'message' => 'Le service d’envoi de codes n’est pas configuré.',
            ], 503);
        }

        $user = User::query()->whereKey($userId)->where('status', 'created')->first();

        if (! $user) {
            $request->session()->forget(['pending_otp_user_id', 'pending_otp_channel']);

            return response()->json([
                'error' => 'otp_context_missing',
                'message' => 'La demande de vérification a expiré. Recommence l’inscription.',
            ], 400);
        }

        $destination = $channel === OtpChannel::Email ? (string) $user->email : (string) $user->phone_e164;

        if (! $this->rateLimit->allow('otp_resend', Crypto::hmac(strtolower($destination)), 1, 60)) {
            return response()->json([
                'error' => 'otp_rate_limited',
                'message' => 'Un code vient déjà d’être envoyé. Patiente une minute.',
            ], 429);
        }

        try {
            $this->otp->issue($user, $destination, $channel, OtpPurpose::ContactVerification, (string) $user->preferred_language);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'delivery_unavailable',
                'message' => 'Le code n’a pas pu être envoyé. Réessaie plus tard.',
            ], 503);
        }

        return response()->json([
            'otp_pending' => true,
            'message' => 'Un code de vérification a été envoyé.',
        ], 202);
    }

    public function requestPasswordReset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:254'],
            'channel' => ['required', 'string', 'in:email,sms,whatsapp'],
        ]);

        $channel = OtpChannel::from($data['channel']);
        $destination = $channel === OtpChannel::Email
            ? strtolower(trim($data['identifier']))
            : trim($data['identifier']);

        if ($channel === OtpChannel::Email && filter_var($destination, FILTER_VALIDATE_EMAIL) === false) {
            return response()->json(['error' => 'invalid_request', 'message' => 'Saisis une adresse e-mail valide.'], 422);
        }

        if ($channel !== OtpChannel::Email && preg_match('/^\+[1-9][0-9]{6,14}$/', $destination) !== 1) {
            return response()->json(['error' => 'invalid_request', 'message' => 'Saisis un numéro au format international.'], 422);
        }

        if (! $this->otp->isAvailable($channel)) {
            return response()->json([
                'error' => 'delivery_unavailable',
                'message' => 'Le service d’envoi de codes n’est pas configuré. Aucune demande de réinitialisation n’a été créée.',
            ], 503);
        }

        $request->session()->forget(['password_reset_user_id', 'password_reset_channel']);

        $destinationHash = Crypto::hmac(strtolower($destination));

        if (! $this->rateLimit->allow('password_reset_request_destination', $destinationHash, 5, 3600)
            || ! $this->rateLimit->allow('password_reset_request_ip', 'all', 12, 3600)) {
            return response()->json([
                'error' => 'request_rate_limited',
                'message' => 'Trop de demandes. Réessaie plus tard.',
            ], 429);
        }

        $column = $channel === OtpChannel::Email ? 'email' : 'phone_e164';
        $user = User::query()->where($column, $destination)->where('status', '<>', 'suspended')->first();

        if ($user) {
            $request->session()->put('password_reset_user_id', $user->id);
            $request->session()->put('password_reset_channel', $channel->value);

            try {
                $this->otp->issue($user, $destination, $channel, OtpPurpose::PasswordReset, (string) $user->preferred_language);
            } catch (Throwable $error) {
                // Réponse identique pour un compte connu ou inconnu.
                report($error);
            }
        }

        return response()->json([
            'request_accepted' => true,
            'message' => 'Si un compte correspond, un code de vérification a été envoyé.',
        ], 202);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', new StrongPassword],
        ]);

        $userId = (int) $request->session()->get('password_reset_user_id', 0);
        $channel = OtpChannel::tryFrom((string) $request->session()->get('password_reset_channel', ''));

        if ($userId <= 0 || $channel === null) {
            return response()->json([
                'error' => 'invalid_reset',
                'message' => 'La demande a expiré. Recommence la réinitialisation.',
            ], 422);
        }

        try {
            $changed = DB::transaction(function () use ($userId, $channel, $data) {
                $user = User::query()->whereKey($userId)->where('status', '<>', 'suspended')->lockForUpdate()->first();

                if (! $user) {
                    return false;
                }

                $destination = $channel === OtpChannel::Email ? (string) $user->email : (string) $user->phone_e164;

                if (! $this->verifyWithRateLimits($user, $destination, $channel, OtpPurpose::PasswordReset, $data['code'])) {
                    return false;
                }

                $user->forceFill([
                    'password' => Hash::make($data['password']),
                    'failed_login_count' => 0,
                    'locked_until' => null,
                ])->save();

                $this->auth->revokeAllSessions($user->id);

                OtpChallenge::query()
                    ->where('user_id', $user->id)
                    ->where('purpose', OtpPurpose::PasswordReset->value)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                $this->audit->record(
                    'auth.password_reset',
                    'user',
                    $user->id,
                    null,
                    ['password_reset' => true],
                    $user->id,
                    $user->role?->value,
                );

                return true;
            });
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'error' => 'reset_unavailable',
                'message' => 'La réinitialisation est momentanément indisponible.',
            ], 503);
        }

        if (! $changed) {
            return response()->json([
                'error' => 'invalid_reset',
                'message' => 'Code invalide, expiré ou déjà utilisé.',
            ], 422);
        }

        $request->session()->forget(['password_reset_user_id', 'password_reset_channel']);

        return response()->json(['password_changed' => true]);
    }

    private function verifyWithRateLimits(
        User $user,
        string $destination,
        OtpChannel $channel,
        OtpPurpose $purpose,
        string $code,
    ): bool {
        $destinationHash = $this->otp->destinationHash(
            $this->otp->normalizeDestination($destination, $channel)
        );

        if (! $this->rateLimit->allow('otp_verify_'.$purpose->value, $destinationHash, 10, 900)
            || ! $this->rateLimit->allow('otp_verify_ip_'.$purpose->value, 'all', 30, 900)) {
            return false;
        }

        return $this->otp->verify($user, $destination, $channel, $purpose, $code);
    }
}
