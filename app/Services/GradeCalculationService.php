<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Grade;
use App\Models\Enrollment;

class GradeCalculationService
{
    /**
     * Calcula el promedio de una actividad (en caso de que tuviera sub-notas, 
     * aunque actualmente es 1:1 con Grade).
     */
    public function calculateActivityAverage(int $enrollmentId, int $activityId): ?float
    {
        $grade = Grade::where('enrollment_id', $enrollmentId)
            ->where('activity_id', $activityId)
            ->first();

        return $grade ? (float) $grade->value : null;
    }

    /**
     * Calcula el promedio de una materia a partir de actividades y notas precargadas en memoria.
     * Mantiene con exactitud la regla de redistribución proporcional si el peso calificado no suma 100%.
     *
     * @param \Illuminate\Support\Collection $activities
     * @param \Illuminate\Support\Collection $studentGrades (indexado por activity_id)
     * @return float
     */
    public function calculateSubjectAverageFromPreloaded(\Illuminate\Support\Collection $activities, \Illuminate\Support\Collection $studentGrades): float
    {
        if ($activities->isEmpty()) {
            return 0.0;
        }

        $weightedSum = 0;
        $totalPercentage = 0;

        foreach ($activities as $activity) {
            $grade = $studentGrades->get($activity->id);
            $gradeValue = $grade ? (float) $grade->value : null;

            if ($gradeValue !== null) {
                // Cálculo: (Nota * Porcentaje) / 100
                $weightedSum += ($gradeValue * ($activity->percentage / 100));
                $totalPercentage += (float) $activity->percentage;
            }
        }

        // 3. Ajuste si las actividades calificadas no suman 100% 
        // (Se redistribuye el peso proporcionalmente a lo calificado)
        if ($totalPercentage > 0 && $totalPercentage < 100) {
            return ($weightedSum / $totalPercentage) * 100;
        }

        return (float) $weightedSum;
    }

    /**
     * Calcula el promedio de un estudiante en una materia específica para un periodo.
     * Basado en los porcentajes de las actividades.
     */
    public function calculateSubjectAverage(int $enrollmentId, int $assignmentId, int $periodId): float
    {
        // 1. Obtener todas las actividades del periodo para esa asignación
        $activities = Activity::where('assignment_id', $assignmentId)
            ->where('period_id', $periodId)
            ->active()
            ->get();

        if ($activities->isEmpty()) {
            return 0.0;
        }

        $grades = Grade::where('enrollment_id', $enrollmentId)
            ->whereIn('activity_id', $activities->pluck('id'))
            ->get()
            ->keyBy('activity_id');

        return $this->calculateSubjectAverageFromPreloaded($activities, $grades);
    }

    /**
     * Calcula el promedio general del periodo (promedio de todas las materias).
     */
    public function calculatePeriodAverage(int $enrollmentId, int $periodId): float
    {
        $results = \App\Models\PeriodResult::where('enrollment_id', $enrollmentId)
            ->where('period_id', $periodId)
            ->get();

        if ($results->isEmpty()) {
            return 0.0;
        }

        return $results->avg('subject_average');
    }

    /**
     * Calcula el promedio final anual de una materia basado en los promedios de cada periodo.
     * Utiliza el peso (porcentaje) configurado en cada periodo.
     */
    public function calculateFinalSubjectAverage(\Illuminate\Support\Collection $periodResults): float
    {
        if ($periodResults->isEmpty()) {
            return 0.0;
        }

        $weightedSum = 0;
        $totalWeight = 0;

        foreach ($periodResults as $result) {
            $period = $result->period;
            if ($period) {
                $weight = (float) ($period->percentage ?? 0);
                $weightedSum += ($result->subject_average * ($weight / 100));
                $totalWeight += $weight;
            }
        }

        // Si el peso total no es 100%, redistribuimos proporcionalmente a lo que hay
        if ($totalWeight > 0 && $totalWeight < 100) {
            return ($weightedSum / $totalWeight) * 100;
        }

        return $weightedSum;
    }

    /**
     * Calcula el promedio final anual general del estudiante basado en sus resultados finales por materia.
     */
    public function calculateFinalGeneralAverage(\Illuminate\Support\Collection $finalSubjectResults): float
    {
        if ($finalSubjectResults->isEmpty()) {
            return 0.0;
        }

        return $finalSubjectResults->avg('final_average');
    }
}
