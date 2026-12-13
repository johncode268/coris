<?php

namespace App\Enums;

enum UserStatus: string
{
    case Created = 'created';
    case ContactVerified = 'contact_verified';
    case KycSubmitted = 'kyc_submitted';
    case KycApproved = 'kyc_approved';
    case ActivationPending = 'activation_pending';
    case Active = 'active';
    case Suspended = 'suspended';

    public function isUsable(): bool
    {
        return ! in_array($this, [self::Created, self::Suspended], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Créé',
            self::ContactVerified => 'Contact vérifié',
            self::KycSubmitted => 'KYC transmis',
            self::KycApproved => 'KYC approuvé',
            self::ActivationPending => 'Activation en attente',
            self::Active => 'Actif',
            self::Suspended => 'Suspendu',
        };
    }
}
