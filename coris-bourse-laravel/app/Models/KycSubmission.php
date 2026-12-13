<?php

namespace App\Models;

use App\Enums\KycStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycSubmission extends Model
{
    protected $fillable = [
        'user_id', 'activation_deposit_id', 'legal_full_name', 'date_of_birth',
        'country_code', 'document_type', 'document_number_ciphertext',
        'document_last4', 'document_mime', 'private_document_path',
        'document_sha256', 'status', 'rejection_reason', 'reviewed_by',
        'submitted_at', 'reviewed_at',
    ];

    protected $hidden = [
        'document_number_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'status' => KycStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function activationDeposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'activation_deposit_id');
    }
}
