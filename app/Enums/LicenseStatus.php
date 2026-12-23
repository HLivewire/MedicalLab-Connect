<?php

namespace App\Enums;

enum LicenseStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case PendingVerification = 'pending_verification';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::PendingVerification => 'Pending Verification',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'ok',
            self::PendingVerification => 'wr',
            self::Expired, self::Rejected => 'er',
        };
    }
}
