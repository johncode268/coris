<?php

namespace Tests;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    /**
     * Crée un utilisateur de test avec des valeurs uniques.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createUser(array $attributes = []): User
    {
        $suffix = bin2hex(random_bytes(6));

        return User::query()->create(array_merge([
            'full_name' => 'Utilisateur Test',
            'email' => "user-{$suffix}@example.test",
            'username' => "user{$suffix}",
            'country_code' => 'CI',
            'preferred_language' => 'fr',
            'password' => Hash::make('MotDePasse!2345'),
            'role' => 'investor',
            'status' => 'active',
            'contact_verified_at' => now(),
        ], $attributes));
    }

    /**
     * Ouvre une session applicative valide pour l'utilisateur fourni.
     * `EnsureActiveUserSession` vérifie le jeton haché en base, pas seulement
     * le guard Laravel.
     */
    protected function actingAsWithActiveSession(User $user, bool $mfaVerified = false): static
    {
        $token = hash('sha256', 'test-session:'.$user->id.':'.bin2hex(random_bytes(12)));

        UserSession::query()->create([
            'user_id' => $user->id,
            'session_token_hash' => $token,
            'last_activity_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $session = [
            'db_session_token_hash' => $token,
            'role' => $user->role?->value,
        ];

        // Explicitement réinitialiser l'élévation MFA pour que deux appels
        // successifs dans un même test ne se contaminent pas (withSession
        // fusionne les données de session).
        $session['mfa_verified_at'] = $mfaVerified ? time() : null;

        $this->withSession($session);

        return $this->actingAs($user);
    }
}
