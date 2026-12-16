<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Confirmed, self::Failed, self::Expired, self::Cancelled, self::Refunded], true);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Initiated => [self::Pending, self::Confirmed, self::Failed, self::Cancelled, self::Expired],
            self::Pending => [self::Confirmed, self::Failed, self::Cancelled, self::Expired],
            self::Confirmed => [self::Refunded],
            self::Failed, self::Expired, self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
