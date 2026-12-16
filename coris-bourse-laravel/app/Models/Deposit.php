<?php

namespace App\Models;

use App\Enums\DepositStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Deposit extends Model
{
    protected $fillable = [
        'user_id', 'public_reference', 'idempotency_key', 'provider',
        'provider_reference', 'country_code', 'operator_code',
        'payer_phone_ciphertext', 'amount_xof', 'activation_required_xof',
        'currency', 'purpose', 'status', 'provider_transaction_id',
        'checkout_url', 'confirmed_at', 'provider_verified_at',
        'refunded_by', 'refunded_at', 'refund_reference', 'refund_reason',
        'legacy_id',
    ];

    protected $hidden = [
        'payer_phone_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'amount_xof' => 'integer',
            'activation_required_xof' => 'integer',
            'status' => DepositStatus::class,
            'confirmed_at' => 'datetime',
            'provider_verified_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kycSubmission(): HasOne
    {
        return $this->hasOne(KycSubmission::class, 'activation_deposit_id');
    }

    public function isVerifiedActivation(): bool
    {
        return $this->status === DepositStatus::Confirmed
            && $this->purpose === 'activation'
            && $this->currency === 'XOF'
            && $this->provider_verified_at !== null
            && $this->provider_transaction_id
            && $this->amount_xof > 0
            && $this->amount_xof === $this->activation_required_xof;
    }
}
