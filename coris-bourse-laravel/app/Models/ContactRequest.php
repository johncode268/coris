<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactRequest extends Model
{
    protected $fillable = [
        'public_reference', 'full_name', 'email', 'phone_e164', 'category',
        'subject', 'message', 'status', 'locale', 'ip_hash', 'handled_by',
        'handled_at', 'resolution',
    ];

    protected $hidden = ['ip_hash'];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
