<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderWebhook extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider', 'provider_event_id', 'payload_sha256',
        'signature_valid', 'processing_status', 'received_at', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
