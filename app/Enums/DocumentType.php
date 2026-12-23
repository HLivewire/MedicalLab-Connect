<?php

namespace App\Enums;

enum DocumentType: string
{
    case Cv = 'cv';
    case AcademicCertificate = 'academic_certificate';
    case License = 'license';
    case Recommendation = 'recommendation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cv => 'Curriculum Vitae (CV)',
            self::AcademicCertificate => 'Academic Certificate',
            self::License => 'Professional Licence',
            self::Recommendation => 'Recommendation Letter',
            self::Other => 'Supporting Document',
        };
    }
}
