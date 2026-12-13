<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fill extends Model
{
    protected $fillable = [
        'order_id', 'provider_fill_reference', 'quantity', 'price_xof',
        'fee_xof', 'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price_xof' => 'integer',
            'fee_xof' => 'integer',
            'executed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
