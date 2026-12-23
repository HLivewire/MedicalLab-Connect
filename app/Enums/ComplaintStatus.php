<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Open = 'open';
    case Investigating = 'investigating';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Investigating => 'Investigating',
            self::Resolved => 'Resolved',
            self::Dismissed => 'Dismissed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Resolved => 'ok',
            self::Open, self::Investigating => 'wr',
            self::Dismissed => 'er',
        };
    }
}
