<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagerTreasuryPayoutEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider_event_id', 'payout_id', 'provider_status',
        'provider_transaction_id', 'status', 'amount_xof', 'currency',
        'payload_sha256', 'verification_method', 'provider_occurred_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_xof' => 'integer',
            'provider_occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(ManagerTreasuryPayout::class, 'payout_id');
    }
}
