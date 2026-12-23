<?php

namespace App\Enums;

enum UserRole: string
{
    case Professional = 'professional';
    case Employer = 'employer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Professional => 'Medical Lab Professional',
            self::Employer => 'Employer (Hospital / Private Lab)',
            self::Admin => 'Administrator',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Professional => 'professional.dashboard',
            self::Employer => 'employer.dashboard',
            self::Admin => 'admin.dashboard',
        };
    }
}
