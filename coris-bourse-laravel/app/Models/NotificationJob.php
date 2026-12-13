<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationJob extends Model
{
    protected $fillable = [
        'user_id', 'channel', 'template_key', 'locale',
        'destination_ciphertext', 'payload', 'status', 'attempts', 'last_error',
        'next_attempt_at', 'sent_at',
    ];

    protected $hidden = ['destination_ciphertext'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'next_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
