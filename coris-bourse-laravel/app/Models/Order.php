<?php

namespace App\Models;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'instrument_id', 'public_reference', 'idempotency_key',
        'side', 'order_type', 'quantity', 'limit_price_xof', 'reference_price_xof',
        'estimated_fee_xof', 'status', 'broker_reference', 'transmitted_at',
        'transmission_error', 'legacy_id',
    ];

    protected function casts(): array
    {
        return [
            'side' => OrderSide::class,
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
            'quantity' => 'integer',
            'limit_price_xof' => 'integer',
            'reference_price_xof' => 'integer',
            'estimated_fee_xof' => 'integer',
            'transmitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    public function fills(): HasMany
    {
        return $this->hasMany(Fill::class);
    }
}
