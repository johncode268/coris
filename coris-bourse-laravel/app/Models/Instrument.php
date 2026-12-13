<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Instrument extends Model
{
    protected $fillable = [
        'symbol', 'name', 'sector', 'currency', 'market_code',
        'lot_size', 'is_tradable', 'status',
    ];

    protected function casts(): array
    {
        return [
            'lot_size' => 'integer',
            'is_tradable' => 'boolean',
        ];
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(MarketQuote::class);
    }

    public function latestQuote(): HasOne
    {
        return $this->hasOne(MarketQuote::class)->latestOfMany('observed_at');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
