<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Reserved = 'reserved';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Executing = 'executing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Reconciled = 'reconciled';

    public function isOpen(): bool
    {
        return in_array($this, [self::Requested, self::Reserved, self::Approved, self::Executing], true);
    }

    /**
     * Transitions autorisées. `reserved` est conservé pour les données
     * historiques : l'approbation vaut réservation des fonds.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::Reserved, self::Approved, self::Rejected],
            self::Reserved => [self::Approved, self::Rejected, self::Failed],
            self::Approved => [self::Executing, self::Paid, self::Failed],
            self::Executing => [self::Paid, self::Failed],
            self::Paid, self::Failed => [self::Reconciled],
            self::Rejected, self::Reconciled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
