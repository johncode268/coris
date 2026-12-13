<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RateLimitBucket extends Model
{
    protected $primaryKey = 'bucket_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'bucket_key', 'window_started_at', 'request_count', 'created_at', 'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'window_started_at' => 'datetime',
            'request_count' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
