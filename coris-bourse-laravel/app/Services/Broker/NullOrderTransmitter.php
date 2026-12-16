<?php

namespace App\Services\Broker;

use App\Contracts\OrderTransmitter;
use App\Models\Order;
use RuntimeException;

/** Adaptateur neutre : aucune transmission tant que le courtier n'est pas configuré. */
class NullOrderTransmitter implements OrderTransmitter
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function transmit(Order $order): array
    {
        throw new RuntimeException('broker_disabled');
    }
}
