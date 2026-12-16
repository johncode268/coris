<?php

namespace App\Services\Messaging;

use App\Contracts\MessageSender;

/**
 * Choisit l'adaptateur d'envoi d'un canal.
 *
 * `unset` (défaut) ne retourne aucun adaptateur : le message reste en échec
 * explicite plutôt que d'être simulé.
 */
class MessageSenderFactory
{
    public function make(string $channel): ?MessageSender
    {
        $provider = (string) config("coris.notifications.{$channel}", 'unset');

        $sender = match (true) {
            in_array($channel, ['sms', 'whatsapp'], true) && $provider === 'twilio' => new TwilioMessageSender($channel),
            in_array($channel, ['sms', 'whatsapp'], true) && $provider === 'http' => new HttpMessageSender($channel),
            default => null,
        };

        if ($sender === null || ! $sender->isConfigured()) {
            return null;
        }

        return $sender;
    }

    public function isAvailable(string $channel): bool
    {
        return $this->make($channel) !== null;
    }
}
