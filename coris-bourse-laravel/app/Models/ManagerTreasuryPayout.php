<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManagerTreasuryPayout extends Model
{
    protected $fillable = [
        'public_reference', 'idempotency_key', 'provider',
        'provider_reference', 'provider_transaction_id', 'amount_xof',
        'fee_xof', 'total_xof', 'currency', 'destination_country',
        'destination_phone_ciphertext', 'destination_phone_hash',
        'destination_phone_last4', 'status', 'provider_initial_status',
        'provider_initial_payload_sha256', 'provider_payload_sha256',
        'provider_verified_at', 'requested_by', 'actor_role', 'reason',
        'ledger_transaction_id', 'settled_at',
    ];

    protected $hidden = ['destination_phone_ciphertext'];

    protected function casts(): array
    {
        return [
            'amount_xof' => 'integer',
            'fee_xof' => 'integer',
            'total_xof' => 'integer',
            'provider_verified_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ManagerTreasuryPayoutEvent::class, 'payout_id');
    }
}
