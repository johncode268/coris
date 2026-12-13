<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminFinancialOperation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'public_reference', 'idempotency_key', 'operation_type',
        'deposit_purpose', 'user_id', 'actor_user_id', 'actor_role',
        'amount_xof', 'reason', 'external_reference', 'ledger_transaction_id',
        'corrects_operation_id', 'simulated', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_xof' => 'integer',
            'simulated' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function ledgerTransaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class);
    }
}
