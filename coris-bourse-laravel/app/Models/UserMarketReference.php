<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMarketReference extends Model
{
    protected $fillable = [
        'instrument_id', 'price_xof', 'reference_date', 'source_label', 'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'reference_date' => 'date',
            'is_verified' => 'boolean',
        ];
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
}
