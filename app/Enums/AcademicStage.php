<?php

namespace App\Enums;

enum AcademicStage: string
{
    case BASIC_SECONDARY = 'BASIC_SECONDARY';
    case ACADEMIC = 'ACADEMIC';
    case TECHNICAL = 'TECHNICAL';

    public function label(): string
    {
        return match ($this) {
            self::BASIC_SECONDARY => 'Educación Básica Secundaria',
            self::ACADEMIC => 'Educación Media Académica',
            self::TECHNICAL => 'Educación Media Técnica',
        };
    }
}
