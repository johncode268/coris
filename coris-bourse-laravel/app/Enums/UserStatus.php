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

    /**
     * Transitions autorisées. La suspension est réversible vers le dernier
     * état utile connu, matérialisé ici par `contact_verified` ou `active`.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Created => [self::ContactVerified, self::ActivationPending, self::Suspended],
            self::ContactVerified => [self::KycSubmitted, self::ActivationPending, self::Suspended],
            self::KycSubmitted => [self::KycApproved, self::ContactVerified, self::Suspended],
            self::KycApproved => [self::ActivationPending, self::Active, self::Suspended],
            self::ActivationPending => [self::Active, self::Suspended],
            self::Active => [self::Suspended],
            self::Suspended => [self::ContactVerified, self::Active],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
