<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Profil investisseur.
 *
 * Le nom et la langue sont modifiables librement ; un téléphone absent peut
 * être ajouté une seule fois ; le mot de passe exige l'ancien et révoque les
 * autres sessions. Chaque décision est auditée et notifiée.
 */
class ProfileService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function update(User $actor, string $fullName, string $language): User
    {
        $fullName = trim($fullName);
        $language = strtolower(trim($language));

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 160) {
            throw new ProfileServiceException('profile_name_invalid', 422, 'Le nom doit contenir entre 2 et 160 caractères.');
        }

        if (! in_array($language, ['fr', 'en'], true)) {
            throw new ProfileServiceException('profile_language_invalid', 422, 'La langue doit être « fr » ou « en ».');
        }

        return DB::transaction(function () use ($actor, $fullName, $language) {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

            $before = [
                'full_name' => $user->full_name,
                'preferred_language' => $user->preferred_language,
            ];

            if ($before['full_name'] === $fullName && $before['preferred_language'] === $language) {
                return $user;
            }

            $user->forceFill([
                'full_name' => $fullName,
                'preferred_language' => $language,
            ])->save();

            $this->audit->record(
                'profile.updated',
                'user',
                $user->id,
                $before,
                ['full_name' => $fullName, 'preferred_language' => $language],
                $user->id,
                $user->role?->value,
            );

            $this->notifications->queue($user, 'profile.updated', [
                'full_name' => $fullName,
                'preferred_language' => $language,
            ]);

            return $user->refresh();
        });
    }

    public function setInitialPhone(User $actor, string $phone): User
    {
        return DB::transaction(function () use ($actor, $phone) {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

            if ($user->phone_e164 !== null) {
                if (hash_equals((string) $user->phone_e164, $phone)) {
                    return $user;
                }

                throw new ProfileServiceException('profile_phone_already_set', 409, 'Le numéro de téléphone ne peut être renseigné qu’une seule fois.');
            }

            if (User::query()->where('phone_e164', $phone)->exists()) {
                throw new ProfileServiceException('profile_phone_taken', 409, 'Ce numéro est déjà associé à un compte.');
            }

            $user->forceFill(['phone_e164' => $phone])->save();

            $this->audit->record(
                'profile.phone_added',
                'user',
                $user->id,
                ['phone_set' => false],
                ['phone_set' => true],
                $user->id,
                $user->role?->value,
            );

            return $user->refresh();
        });
    }

    public function changePassword(User $actor, string $currentPassword, string $newPassword, ?string $currentSessionTokenHash): void
    {
        if (! Hash::check($currentPassword, (string) $actor->password)) {
            throw new ProfileServiceException('profile_current_password_invalid', 422, 'Le mot de passe actuel est incorrect.');
        }

        if (Hash::check($newPassword, (string) $actor->password)) {
            throw new ProfileServiceException('profile_password_unchanged', 422, 'Le nouveau mot de passe doit être différent de l’actuel.');
        }

        DB::transaction(function () use ($actor, $newPassword, $currentSessionTokenHash) {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

            $user->forceFill(['password' => Hash::make($newPassword)])->save();

            $sessions = UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at');

            if (is_string($currentSessionTokenHash) && $currentSessionTokenHash !== '') {
                $sessions->where('session_token_hash', '<>', $currentSessionTokenHash);
            }

            $sessions->update(['revoked_at' => now()]);

            $this->audit->record(
                'profile.password_changed',
                'user',
                $user->id,
                null,
                ['other_sessions_revoked' => true],
                $user->id,
                $user->role?->value,
            );

            $this->notifications->queue($user, 'profile.password_changed', []);
        });
    }
}
