<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Séance de marché.
 *
 * Le contrôle reste désactivé par défaut (`CORIS_ENFORCE_SESSION=false`) tant
 * que le calendrier n'est pas contractualisé. Quand il est activé, un ordre
 * n'est accepté que pendant les jours et heures configurés, dans le fuseau
 * indiqué.
 */
class MarketSessionService
{
    public function isEnforced(): bool
    {
        return (bool) config('coris.trading.session.enforce', false);
    }

    public function isOpen(?Carbon $at = null): bool
    {
        if (! $this->isEnforced()) {
            return true;
        }

        $timezone = (string) config('coris.trading.session.timezone', 'Africa/Ouagadougou');
        $moment = $at === null ? now($timezone) : $at->copy()->setTimezone($timezone);

        $days = array_map('intval', (array) config('coris.trading.session.days', [1, 2, 3, 4, 5]));

        if (! in_array((int) $moment->dayOfWeekIso, $days, true)) {
            return false;
        }

        $open = (string) config('coris.trading.session.open', '09:00');
        $close = (string) config('coris.trading.session.close', '15:30');
        $current = $moment->format('H:i');

        return $current >= $open && $current <= $close;
    }

    public function assertOpen(): void
    {
        if (! $this->isOpen()) {
            throw new OrderServiceException(
                'market_closed',
                409,
                'Le marché est fermé. Les ordres sont acceptés uniquement pendant la séance.',
            );
        }
    }
}
