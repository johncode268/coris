<?php

namespace App\Services;

use App\Contracts\OrderTransmitter;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Transmission d'un ordre au courtier.
 *
 * Succès : l'ordre passe en `submitted` et porte la référence du partenaire.
 * Échec : l'ordre reste `pending`, l'erreur est enregistrée et auditée. Aucune
 * exécution n'est simulée, aucun statut financier n'est inventé.
 */
class OrderTransmissionService
{
    public function __construct(
        private readonly OrderTransmitter $transmitter,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function isEnabled(): bool
    {
        return $this->transmitter->isEnabled();
    }

    public function transmit(User $actor, Order $order): bool
    {
        if (! $this->transmitter->isEnabled()) {
            return false;
        }

        if ($order->status?->value !== 'pending') {
            return false;
        }

        try {
            $result = $this->transmitter->transmit($order->loadMissing('instrument'));
        } catch (Throwable $error) {
            $order->forceFill(['transmission_error' => mb_substr($error->getMessage(), 0, 255)])->save();

            $this->audit->record(
                'order.transmission_failed',
                'order',
                $order->public_reference,
                ['status' => $order->status?->value],
                ['status' => 'pending', 'error' => mb_substr($error->getMessage(), 0, 255)],
                $actor->id,
                $actor->role?->value,
            );

            return false;
        }

        return DB::transaction(function () use ($order, $actor, $result) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status?->value !== 'pending') {
                return true;
            }

            $locked->forceFill([
                'status' => 'submitted',
                'broker_reference' => $result['reference'],
                'transmitted_at' => now(),
                'transmission_error' => null,
            ])->save();

            $this->audit->record(
                'order.transmitted',
                'order',
                $locked->public_reference,
                ['status' => 'pending'],
                ['status' => 'submitted', 'broker_reference' => $result['reference']],
                $actor->id,
                $actor->role?->value,
            );

            $this->notifications->queue($actor, 'order.transmitted', [
                'public_reference' => $locked->public_reference,
                'status' => 'submitted',
            ]);

            return true;
        });
    }
}
