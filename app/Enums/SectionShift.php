<?php

namespace App\Enums;

enum SectionShift: string
{
    case MORNING   = 'MORNING';
    case AFTERNOON = 'AFTERNOON';
    case FULL      = 'FULL';

    /**
     * Etiqueta descriptiva para el boletín y visualizaciones.
     */
    public function label(): string
    {
        return match ($this) {
            self::MORNING   => 'Jornada Mañana',
            self::AFTERNOON => 'Jornada Tarde',
            self::FULL      => 'Jornada Completa',
        };
    }

    /**
     * Etiqueta corta para certificados donde el texto previo ya incluye la palabra "jornada".
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::MORNING   => 'Mañana',
            self::AFTERNOON => 'Tarde',
            self::FULL      => 'Completa',
        };
    }

    /**
     * Lista de valores escalares válidos.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
