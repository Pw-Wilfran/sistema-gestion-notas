<?php

namespace App\Enums;

enum AcademicYearStatus: string
{
    case ACTIVE   = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case CLOSED   = 'CLOSED';

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this === self::INACTIVE;
    }

    public function isClosed(): bool
    {
        return $this === self::CLOSED;
    }

    /** Valores válidos para validación */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
