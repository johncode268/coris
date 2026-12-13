<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketQuote extends Model
{
    protected $fillable = [
        'instrument_id', 'price_xof', 'previous_price_xof', 'opening_price_xof',
        'change_xof', 'change_percent', 'volume', 'global_capitalization_xof',
        'source', 'observed_at',
    ];

    protected function casts(): array
    {
        return [
            'price_xof' => 'integer',
            'previous_price_xof' => 'integer',
            'opening_price_xof' => 'integer',
            'change_xof' => 'integer',
            'change_percent' => 'decimal:4',
            'volume' => 'integer',
            'global_capitalization_xof' => 'integer',
            'observed_at' => 'datetime',
        ];
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
}
