<?php

namespace App\Enums;

enum Role: string
{
    case Investor = 'investor';
    case BackOffice = 'back_office';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function canonical(): string
    {
        return match ($this) {
            self::Investor => 'USER',
            self::BackOffice => 'BACK_OFFICE',
            self::Admin => 'ADMIN',
            self::SuperAdmin => 'SUPER_ADMIN',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Investor;
    }

    public function home(): string
    {
        return match ($this) {
            self::Investor => '/investor/dashboard',
            self::BackOffice, self::Admin => '/admin/dashboard',
            self::SuperAdmin => '/super-admin/dashboard',
        };
    }

    /** @return list<string> */
    public static function staffValues(): array
    {
        return [self::BackOffice->value, self::Admin->value, self::SuperAdmin->value];
    }
}
