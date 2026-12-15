<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Saspay\SaspayClient;
use App\Support\Crypto;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly RateLimitService $rateLimit,
        private readonly AuditService $audit,
    ) {}

    /**
     * Authentifie un utilisateur et ouvre la session applicative.
     *
     * @return array{ok: bool, limited?: bool, requires_totp?: bool, totp_setup_required?: bool, user?: User}
     */
    public function authenticate(
        Request $request,
        string $identifier,
        string $password,
        string $totpCode = '',
    ): array {
        $identifier = trim($identifier);

        if ($identifier === '' || strlen($identifier) > 254 || strlen($password) > 128) {
            return ['ok' => false];
        }

        if (! $this->rateLimit->allow('login', strtolower($identifier), 8, 900)) {
            return ['ok' => false, 'limited' => true];
        }

        // Les e-mails sont stockés en minuscules. PostgreSQL compare les chaînes
        // de façon sensible à la casse (contrairement à SQLite), donc on
        // normalise l'identifiant avant la recherche pour que la connexion reste
        // insensible à la casse quel que soit le SGBD.
        $email = str_contains($identifier, '@') ? strtolower($identifier) : null;

        $user = User::query()
            ->where('email', $email ?? $identifier)
            ->orWhere('username', $identifier)
            ->first();

        // Toujours exécuter un hachage pour lisser le temps de réponse.
        $hash = $user?->getAuthPassword() ?? '$argon2id$v=19$m=65536,t=3,p=1$bHpORExhcXhYQ1dYS1FQdg$7ASnro43txPE3M1E9V3h8ysgu68qr/rAXA/OJVSoRRI';
        $passwordValid = Hash::check($password, $hash);

        if (! $user || ! $passwordValid || ($user->locked_until !== null && $user->locked_until->isFuture())) {
            if ($user) {
                $this->recordFailedLogin($user);
            }

            return ['ok' => false];
        }

        if (in_array($user->status?->value, ['suspended', 'created'], true)) {
            return ['ok' => false];
        }

        if ($user->isStaff()) {
            if (! $user->totp_enabled || ! is_string($user->totp_secret_ciphertext) || $user->totp_secret_ciphertext === '') {
                return ['ok' => false, 'totp_setup_required' => true];
            }

            if ($totpCode === '') {
                return ['ok' => false, 'requires_totp' => true];
            }

            try {
                $secret = Crypto::decrypt($user->totp_secret_ciphertext);
            } catch (\Throwable) {
                return ['ok' => false];
            }

            if (! Totp::verify($secret, $totpCode)) {
                $this->recordFailedLogin($user);

                return ['ok' => false];
            }
        }

        DB::transaction(function () use ($user, $request) {
            $user->forceFill([
                'failed_login_count' => 0,
                'locked_until' => null,
                'last_login_at' => now(),
            ])->save();

            $previous = (string) $request->session()->get('db_session_token_hash', '');

            if ($previous !== '') {
                UserSession::query()
                    ->where('session_token_hash', $previous)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->regenerate();

            Auth::guard('web')->login($user);

            $tokenHash = hash('sha256', $request->session()->getId());
            $idle = $user->isStaff()
                ? (int) config('coris.session.staff_idle_minutes', 15)
                : (int) config('coris.session.investor_idle_minutes', 60);

            UserSession::query()->create([
                'user_id' => $user->id,
                'session_token_hash' => $tokenHash,
                'user_agent_hash' => $this->userAgentHash($request),
                'ip_hash' => $this->ipHash($request),
                'last_activity_at' => now(),
                'expires_at' => now()->addMinutes($idle),
            ]);

            $request->session()->put('db_session_token_hash', $tokenHash);
            $request->session()->put('role', $user->role?->value);

            if ($user->isStaff()) {
                $request->session()->put('mfa_verified_at', time());
            }

            $this->audit->record(
                'auth.login',
                'user',
                $user->id,
                null,
                ['role' => $user->role?->value],
                $user->id,
                $user->role?->value,
            );
        });

        return ['ok' => true, 'user' => $user->refresh()];
    }

    public function logout(Request $request): void
    {
        $tokenHash = (string) $request->session()->get('db_session_token_hash', '');

        if ($tokenHash !== '') {
            UserSession::query()
                ->where('session_token_hash', $tokenHash)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function revokeAllSessions(int $userId): void
    {
        UserSession::query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function recordFailedLogin(User $user): void
    {
        // Les échecs mot de passe et TOTP sont comptés ensemble pour empêcher
        // la force brute MFA distribuée sur plusieurs adresses IP.
        $count = $user->failed_login_count + 1;

        $user->forceFill([
            'failed_login_count' => min($count, 65535),
            'locked_until' => $count >= 10 ? now()->addMinutes(15) : $user->locked_until,
        ])->save();
    }

    /** @return array<string, mixed> */
    public function sessionPayload(Request $request, User $user): array
    {
        $activationDeposit = (int) app(SettingsService::class)->activationDepositXof();
        $pending = $user->deposits()
            ->where('purpose', 'activation')
            ->whereIn('status', ['initiated', 'pending'])
            ->latest('id')
            ->first();

        $verified = $user->deposits()
            ->where('provider', SaspayClient::PROVIDER)
            ->where('purpose', 'activation')
            ->where('status', 'confirmed')
            ->where('currency', 'XOF')
            ->whereNotNull('provider_verified_at')
            ->whereColumn('activation_required_xof', 'amount_xof')
            ->whereDoesntHave('kycSubmission')
            ->exists();

        $permissions = [];
        $rbac = app(RbacService::class);

        if ($user->role === Role::Admin) {
            foreach (['admin.financial.deposit', 'admin.financial.withdrawal'] as $permission) {
                if ($rbac->hasPermission($user, $permission)) {
                    $permissions[] = $permission;
                }
            }
        }

        return [
            'csrf' => $request->session()->token(),
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'canonical_role' => $user->role?->canonical(),
                'status' => $user->status?->value,
                'activation_deposit_xof' => $activationDeposit,
                'activation_payment_verified' => $verified,
                'activation_payment_available' => $user->role === Role::Investor && $this->paymentProviderReady(),
                'activation_payment_pending_reference' => $user->role === Role::Investor ? $pending?->public_reference : null,
                'activation_payment_pending_amount_xof' => $user->role === Role::Investor ? $pending?->amount_xof : null,
                'permissions' => $permissions,
                'home' => $user->role?->home(),
            ],
        ];
    }

    public function paymentProviderReady(): bool
    {
        return app(SaspayClient::class)->enabled();
    }

    /**
     * État du dépôt d'activation pour l'espace investisseur.
     *
     * Le portail React n'a pas accès aux endpoints de session : ces valeurs
     * sont partagées via Inertia pour afficher le paiement d'activation.
     *
     * @return array{required_xof: int, verified: bool, available: bool, pending_reference: ?string, pending_amount_xof: ?int, checkout_url: ?string}
     */
    public function activationState(User $user): array
    {
        $required = (int) app(SettingsService::class)->activationDepositXof();

        $pending = $user->deposits()
            ->where('purpose', 'activation')
            ->whereIn('status', ['initiated', 'pending'])
            ->latest('id')
            ->first();

        $verified = $user->deposits()
            ->where('provider', SaspayClient::PROVIDER)
            ->where('purpose', 'activation')
            ->where('status', 'confirmed')
            ->where('currency', 'XOF')
            ->whereNotNull('provider_verified_at')
            ->whereColumn('activation_required_xof', 'amount_xof')
            ->whereDoesntHave('kycSubmission')
            ->exists();

        return [
            'required_xof' => $required,
            'verified' => $verified,
            'available' => $user->role === Role::Investor && $this->paymentProviderReady(),
            'pending_reference' => $pending?->public_reference,
            'pending_amount_xof' => $pending === null ? null : (int) $pending->amount_xof,
            'checkout_url' => $pending?->checkout_url,
        ];
    }

    public function ipHash(Request $request): ?string
    {
        $ip = $request->ip();

        if (! $ip) {
            return null;
        }

        $packed = @inet_pton($ip);

        return $packed === false ? null : hash_hmac('sha256', $packed, Crypto::key());
    }

    public function userAgentHash(Request $request): ?string
    {
        $agent = substr((string) $request->userAgent(), 0, 500);

        return $agent === '' ? null : hash_hmac('sha256', $agent, Crypto::key());
    }

    public static function uuidV4(): string
    {
        return (string) Str::uuid();
    }
}
