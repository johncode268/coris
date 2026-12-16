<?php

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Profil investisseur.
 *
 * Le nom et la langue sont modifiables librement ; le numéro de téléphone
 * n'est jamais changé sans un code OTP envoyé au nouveau numéro ; le mot de
 * passe exige l'ancien et révoque toutes les autres sessions. Chaque décision
 * est auditée et notifiée.
 */
class ProfileService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly OtpService $otp,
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

    /** Envoie un code de vérification au nouveau numéro. */
    public function requestPhoneChange(User $actor, string $phone): void
    {
        $phone = trim($phone);

        if (preg_match('/^\+[1-9][0-9]{6,14}$/', $phone) !== 1) {
            throw new ProfileServiceException('profile_phone_invalid', 422, 'Le numéro doit être au format international (+…).');
        }

        $taken = User::query()
            ->where('phone_e164', $phone)
            ->whereKeyNot($actor->id)
            ->exists();

        if ($taken) {
            throw new ProfileServiceException('profile_phone_taken', 409, 'Ce numéro est déjà rattaché à un autre compte.');
        }

        $this->requirePhoneChannel();

        try {
            $this->otp->issue(
                $actor,
                $phone,
                OtpChannel::Sms,
                OtpPurpose::PhoneChange,
                $actor->preferred_language === 'en' ? 'en' : 'fr',
            );
        } catch (ProfileServiceException $error) {
            throw $error;
        } catch (\Throwable) {
            throw new ProfileServiceException('profile_phone_otp_unavailable', 503, 'Le code de vérification ne peut pas être envoyé maintenant.');
        }
    }

    public function confirmPhoneChange(User $actor, string $phone, string $code): User
    {
        $phone = trim($phone);

        if (preg_match('/^\+[1-9][0-9]{6,14}$/', $phone) !== 1) {
            throw new ProfileServiceException('profile_phone_invalid', 422, 'Le numéro doit être au format international (+…).');
        }

        if ($this->otp->verify($actor, $phone, OtpChannel::Sms, OtpPurpose::PhoneChange, $code) !== true) {
            throw new ProfileServiceException('profile_phone_code_invalid', 422, 'Le code de vérification est invalide ou expiré.');
        }

        return DB::transaction(function () use ($actor, $phone) {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

            if ($user->phone_e164 === $phone) {
                return $user;
            }

            $before = $user->phone_e164;

            $user->forceFill([
                'phone_e164' => $phone,
                'contact_verified_at' => now(),
            ])->save();

            $this->audit->record(
                'profile.phone_changed',
                'user',
                $user->id,
                ['phone_e164' => $before],
                ['phone_e164' => $phone],
                $user->id,
                $user->role?->value,
            );

            $this->notifications->queue($user, 'profile.phone_changed', [
                'phone_e164' => $phone,
            ]);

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

    private function requirePhoneChannel(): void
    {
        if (! $this->otp->isAvailable(OtpChannel::Sms)) {
            throw new ProfileServiceException(
                'profile_phone_otp_unavailable',
                503,
                'Le changement de numéro n’est pas encore activé. Un cannal SMS doit être configuré.',
            );
        }
    }
}
