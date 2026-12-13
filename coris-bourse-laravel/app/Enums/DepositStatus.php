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
}
