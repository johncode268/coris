<?php

namespace App\Services;

use App\Models\NotificationJob;
use App\Models\User;
use App\Support\Crypto;

/**
 * File de notifications applicatives.
 *
 * Les messages sont enregistrés chiffrés (destination) et restent à l'état
 * `queued` tant qu'aucun fournisseur d'envoi n'est configuré et validé. Aucun
 * envoi réel n'est simulé : la trace de la demande est simplement conservée
 * pour traitement par un canal habilité.
 */
class NotificationService
{
    /** @param array<string, mixed> $payload */
    public function queue(User $user, string $templateKey, array $payload = [], ?string $destination = null, string $channel = 'email'): NotificationJob
    {
        if (! in_array($channel, ['email', 'sms', 'whatsapp'], true)) {
            throw new \InvalidArgumentException('Canal de notification inconnu.');
        }

        $target = $destination;

        if ($target === null || $target === '') {
            $target = $channel === 'email'
                ? (string) ($user->email ?? '')
                : (string) ($user->phone_e164 ?? '');
        }

        if ($target === '') {
            throw new \RuntimeException('Aucune destination de notification disponible.');
        }

        return NotificationJob::query()->create([
            'user_id' => $user->id,
            'channel' => $channel,
            'template_key' => mb_substr($templateKey, 0, 100),
            'locale' => $user->preferred_language === 'en' ? 'en' : 'fr',
            'destination_ciphertext' => Crypto::encrypt($target),
            'payload' => $payload,
            'status' => 'queued',
            'attempts' => 0,
            'next_attempt_at' => now(),
        ]);
    }
}
