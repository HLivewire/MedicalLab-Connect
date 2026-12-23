<?php

namespace App\Enums;

enum LabCadre: string
{
    case Scientist = 'health_laboratory_scientist';
    case Technologist = 'health_laboratory_technologist';
    case Technician = 'health_laboratory_technician';
    case Assistant = 'health_laboratory_assistant';

    public function label(): string
    {
        return match ($this) {
            self::Scientist => 'Health Laboratory Scientist',
            self::Technologist => 'Health Laboratory Technologist',
            self::Technician => 'Health Laboratory Technician',
            self::Assistant => 'Health Laboratory Assistant',
        };
    }
}
