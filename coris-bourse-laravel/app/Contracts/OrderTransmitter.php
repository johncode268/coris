<?php

namespace App\Contracts;

use App\Models\Order;

/**
 * Adaptateur de transmission des ordres au courtier / à la SGI.
 *
 * Le contrat est volontairement minimal : aucune sémantique de réponse n'est
 * présumée au-delà d'une référence de transmission. Un échec ne doit jamais
 * faire croire à une exécution.
 */
interface OrderTransmitter
{
    public function isEnabled(): bool;

    /**
     * @return array{reference: string, raw?: array<string, mixed>}
     */
    public function transmit(Order $order): array;
}
