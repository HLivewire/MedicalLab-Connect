<?php

namespace App\Enums;

enum InstitutionType: string
{
    case PublicHospital = 'public_hospital';
    case PrivateHospital = 'private_hospital';
    case PrivateLaboratory = 'private_laboratory';
    case DiagnosticCenter = 'diagnostic_center';
    case ResearchInstitute = 'research_institute';
    case NgoHealthFacility = 'ngo_health_facility';

    public function label(): string
    {
        return match ($this) {
            self::PublicHospital => 'Public Hospital',
            self::PrivateHospital => 'Private Hospital',
            self::PrivateLaboratory => 'Private Laboratory',
            self::DiagnosticCenter => 'Diagnostic Center',
            self::ResearchInstitute => 'Research Institute',
            self::NgoHealthFacility => 'NGO / Faith-Based Health Facility',
        };
    }
}
