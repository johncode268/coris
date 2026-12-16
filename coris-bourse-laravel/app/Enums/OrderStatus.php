<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Submitted = 'submitted';
    case PartiallyFilled = 'partially_filled';
    case Filled = 'filled';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Failed = 'failed';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Submitted, self::Rejected, self::Failed, self::Cancelled],
            self::Submitted => [self::PartiallyFilled, self::Filled, self::Cancelled, self::Rejected, self::Failed],
            self::PartiallyFilled => [self::PartiallyFilled, self::Filled, self::Cancelled],
            self::Filled, self::Cancelled, self::Rejected, self::Failed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Submitted, self::PartiallyFilled], true);
    }
}
