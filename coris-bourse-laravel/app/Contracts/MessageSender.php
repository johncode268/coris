<?php

namespace App\Contracts;

/**
 * Envoi d'un message libre (notification) sur un canal donné.
 *
 * Un adaptateur qui n'est pas configuré doit le dire explicitement : aucun
 * envoi n'est simulé.
 */
interface MessageSender
{
    public function isConfigured(): bool;

    public function send(string $destination, string $message, ?string $subject = null): void;
}
