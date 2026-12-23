<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case Available = 'available';
    case OpenToOffers = 'open_to_offers';
    case LocumOnly = 'locum_only';
    case EmployedNotLooking = 'employed_not_looking';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available Immediately',
            self::OpenToOffers => 'Open to Opportunities',
            self::LocumOnly => 'Available for Locum / Relief',
            self::EmployedNotLooking => 'Employed (Not Looking)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'ok',
            self::OpenToOffers, self::LocumOnly => 'en',
            self::EmployedNotLooking => 'wr',
        };
    }
}
