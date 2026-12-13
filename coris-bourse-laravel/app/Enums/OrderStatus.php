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
}
