<?php

namespace App\Enums;

enum ReportType: string
{
    case PERIOD = 'PERIOD';
    case FINAL = 'FINAL';

    public function isFinal(): bool
    {
        return $this === self::FINAL;
    }

    public function isPeriod(): bool
    {
        return $this === self::PERIOD;
    }
}
