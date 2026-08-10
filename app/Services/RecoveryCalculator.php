<?php

namespace App\Services;

class RecoveryCalculator
{
    // Modelos de cálculo de nota final
    public const CALCULATION_REPLACE = 'REPLACE';      // Nota de recuperación reemplaza la original
    public const CALCULATION_MINIMUM = 'MINIMUM';      // Si aprueba, usa la nota mínima aprobatoria
    public const CALCULATION_AVERAGE = 'AVERAGE';      // Promedio entre nota original y recuperación

    /**
     * Calcula la nota final basado en el modelo de cálculo seleccionado.
     */
    public function calculateFinalScore(
        float $previousScore, 
        float $recoveryScore, 
        float $passingScore, 
        string $model = self::CALCULATION_MINIMUM
    ): float {
        switch ($model) {
            case self::CALCULATION_REPLACE:
                return $recoveryScore;

            case self::CALCULATION_MINIMUM:
                if ($recoveryScore >= $passingScore) {
                    return $passingScore;
                }
                return $recoveryScore;

            case self::CALCULATION_AVERAGE:
                return ($previousScore + $recoveryScore) / 2;

            default:
                return $recoveryScore;
        }
    }
}
