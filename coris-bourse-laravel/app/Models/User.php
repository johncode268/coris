<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'full_name',
        'email',
        'username',
        'phone_e164',
        'country_code',
        'preferred_language',
        'password',
        'role',
        'status',
        'totp_secret_ciphertext',
        'totp_enabled',
        'totp_confirmed_at',
        'failed_login_count',
        'locked_until',
        'email_verified_at',
        'contact_verified_at',
        'last_login_at',
        'legacy_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'contact_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'totp_confirmed_at' => 'datetime',
            'totp_enabled' => 'boolean',
            'failed_login_count' => 'integer',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => UserStatus::class,
        ];
    }

    public function account(): HasOne
    {
        return $this->hasOne(Account::class);
    }

    public function kycSubmissions(): HasMany
    {
        return $this->hasMany(KycSubmission::class);
    }

    public function latestKycSubmission(): HasOne
    {
        return $this->hasOne(KycSubmission::class)->latestOfMany();
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function permissionGrants(): HasMany
    {
        return $this->hasMany(AdminPermissionGrant::class, 'admin_user_id');
    }

    public function isStaff(): bool
    {
        return $this->role instanceof Role && $this->role->isStaff();
    }

    public function isInvestor(): bool
    {
        return $this->role === Role::Investor;
    }

    public function prefersFrench(): bool
    {
        return $this->preferred_language !== 'en';
    }
}
