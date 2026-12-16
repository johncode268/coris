<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Connexion par compte Google (OAuth 2 via Laravel Socialite).
 *
 * Le parcours reste fail-closed : sans identifiants Google configurés, aucune
 * redirection n'est tentée et l'utilisateur revient sur /login avec un message.
 * Aucune valeur secrète n'est codée en dur.
 */
class GoogleController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AuditService $audit,
    ) {}

    public function redirect(): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->unavailable();
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->unavailable();
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $error) {
            report($error);

            return redirect()
                ->route('login')
                ->with('error', 'La connexion Google n’a pas abouti. Réessayez ou utilisez votre mot de passe.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($googleId === '' || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()
                ->route('login')
                ->with('error', 'Le compte Google ne fournit pas d’adresse e-mail vérifiable.');
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($user !== null && $user->google_id !== null && ! hash_equals((string) $user->google_id, $googleId)) {
            return redirect()
                ->route('login')
                ->with('error', 'Cette adresse e-mail est déjà associée à un autre compte Google.');
        }

        if ($user !== null && $user->status?->value === 'suspended') {
            return redirect()
                ->route('login')
                ->with('error', 'Ce compte est suspendu. Contactez le support CORIS BOURSE.');
        }

        $created = false;

        if ($user === null) {
            $user = $this->createInvestor($googleUser, $googleId, $email);
            $created = true;
        } else {
            $changes = ['google_id' => $googleId, 'email_verified_at' => $user->email_verified_at ?? now()];

            $user->forceFill($changes)->save();
        }

        $this->audit->record(
            $created ? 'auth.google.registered' : 'auth.google.linked',
            'user',
            $user->id,
            null,
            ['role' => $user->role?->value, 'email' => $user->email],
            $user->id,
            $user->role?->value,
        );

        $this->auth->loginUser($request, $user);

        if ($user->isInvestor() && ! $user->hasCompletedActivation()) {
            return redirect()->route('investor.activation');
        }

        return redirect($user->role?->home() ?? '/');
    }

    private function createInvestor(SocialiteUser $googleUser, string $googleId, string $email): User
    {
        return DB::transaction(function () use ($googleUser, $googleId, $email) {
            $user = User::query()->create([
                'full_name' => $this->displayName($googleUser, $email),
                'email' => $email,
                'google_id' => $googleId,
                'username' => $this->uniqueUsername($email),
                'country_code' => (string) (config('coris.countries')[2] ?? 'CI'),
                'preferred_language' => 'fr',
                'password' => Hash::make(Str::random(48)),
                'role' => Role::Investor,
                'status' => 'created',
                'email_verified_at' => now(),
            ]);

            Account::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['status' => 'pending'],
            );

            return $user;
        });
    }

    private function displayName(SocialiteUser $googleUser, string $email): string
    {
        $name = trim((string) $googleUser->getName());
        $name = $name !== '' ? $name : (string) strstr($email, '@', true);

        return mb_substr($name === '' ? 'Investisseur Google' : $name, 0, 160);
    }

    private function uniqueUsername(string $email): string
    {
        $base = strtolower((string) strstr($email, '@', true));
        $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?? '';
        $base = trim($base, '._-');

        if (strlen($base) < 3) {
            $base = 'investisseur';
        }

        $base = substr($base, 0, 50);
        $candidate = $base;
        $suffix = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = substr($base, 0, 50).$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function configured(): bool
    {
        return (string) config('services.google.client_id', '') !== ''
            && (string) config('services.google.client_secret', '') !== '';
    }

    private function unavailable(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('error', 'La connexion Google n’est pas configurée sur ce serveur. Utilisez votre mot de passe.');
    }
}
