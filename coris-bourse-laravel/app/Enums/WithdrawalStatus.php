<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Reserved = 'reserved';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Executing = 'executing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Reconciled = 'reconciled';

    public function isOpen(): bool
    {
        return in_array($this, [self::Requested, self::Reserved, self::Approved, self::Executing], true);
    }
}
