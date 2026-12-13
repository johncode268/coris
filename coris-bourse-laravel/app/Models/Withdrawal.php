<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id', 'public_reference', 'idempotency_key', 'provider',
        'amount_xof', 'amount_xaf', 'fx_rate', 'fee_xof', 'fee_bearer',
        'destination_country', 'destination_phone_ciphertext',
        'destination_operator', 'destination_last4', 'provider_reference',
        'status', 'decision_reason', 'decided_by', 'decided_at', 'paid_at',
    ];

    protected $hidden = [
        'destination_phone_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'amount_xof' => 'integer',
            'amount_xaf' => 'integer',
            'fx_rate' => 'decimal:6',
            'fee_xof' => 'integer',
            'status' => WithdrawalStatus::class,
            'decided_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decisionMaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
