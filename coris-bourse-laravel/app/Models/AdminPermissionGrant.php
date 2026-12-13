<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminPermissionGrant extends Model
{
    protected $fillable = [
        'admin_user_id', 'permission_code', 'max_amount_xof',
        'enabled', 'expires_at', 'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'max_amount_xof' => 'integer',
            'enabled' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
