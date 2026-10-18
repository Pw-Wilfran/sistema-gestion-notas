<?php

namespace App\Services;

use App\Models\DisciplinePeriodResult;
use App\Models\DisciplineResult;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisciplineService
{
    /**
     * Obtiene la calificación anual histórica de disciplina de una matrícula.
     */
    public function getForEnrollment(Enrollment $enrollment): ?DisciplineResult
    {
        return DisciplineResult::where('enrollment_id', $enrollment->id)->first();
    }

    /**
     * Registra o actualiza la calificación anual histórica de disciplina.
     */
    public function saveForEnrollment(Enrollment $enrollment, float|int|string $scoreInput, Teacher $teacher): DisciplineResult
    {
        if (!is_numeric($scoreInput)) {
            throw ValidationException::withMessages([
                'score' => 'La calificación de disciplina debe ser numérica.'
            ]);
        }

        $numScore = (float) $scoreInput;

        // 1. Validar año académico no cerrado (política del proyecto)
        $academicYear = $enrollment->academicYear;
        if ($academicYear && ($academicYear->status === 'CLOSED' || $academicYear->status === \App\Enums\AcademicYearStatus::CLOSED->value)) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede registrar o modificar la disciplina en un año académico cerrado.'
            ]);
        }

        // 2. Validar pertenencia institucional
        if ((int) $teacher->institution_id !== (int) $enrollment->institution_id) {
            throw ValidationException::withMessages([
                'institution' => 'El docente no pertenece a la misma institución de la matrícula.'
            ]);
        }

        // 3. Validar existencia del GradingSystem del año académico (VAL-01)
        $gradingSystem = $academicYear?->gradingSystem;
        if (!$gradingSystem) {
            throw ValidationException::withMessages([
                'grading_system' => 'No hay un sistema de calificación configurado para el año académico de la matrícula.'
            ]);
        }

        // 4. Validar rango contra el GradingSystem
        $min = (float) $gradingSystem->min_value;
        $max = (float) $gradingSystem->max_value;
        if ($numScore < $min || $numScore > $max) {
            throw ValidationException::withMessages([
                'score' => "La calificación {$numScore} está fuera del rango permitido ({$min} - {$max})."
            ]);
        }

        // 5. Validar precisión decimal
        $allowedDecimals = (int) ($gradingSystem->decimal_places ?? 2);
        $rawScoreStr = (string) $scoreInput;
        if (strpos($rawScoreStr, '.') !== false) {
            $decimalsCount = strlen(substr(strrchr($rawScoreStr, '.'), 1));
            if ($decimalsCount > $allowedDecimals) {
                throw ValidationException::withMessages([
                    'score' => "La calificación no puede tener más de {$allowedDecimals} decimales."
                ]);
            }
        }

        $roundedScore = round($numScore, $allowedDecimals);

        return DB::transaction(function () use ($enrollment, $teacher, $roundedScore) {
            return DisciplineResult::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'institution_id' => $enrollment->institution_id,
                    'teacher_id'     => $teacher->id,
                    'score'          => $roundedScore,
                ]
            );
        });
    }

    /**
     * Obtiene la calificación de disciplina de una matrícula para un período específico.
     */
    public function getForEnrollmentPeriod(Enrollment $enrollment, Period $period): ?DisciplinePeriodResult
    {
        return DisciplinePeriodResult::where('enrollment_id', $enrollment->id)
            ->where('period_id', $period->id)
            ->first();
    }

    /**
     * Registra o actualiza la calificación de disciplina de un período de forma idempotente.
     */
    public function saveForEnrollmentPeriod(
        Enrollment $enrollment,
        Period $period,
        float|int|string $scoreInput,
        Teacher $teacher
    ): DisciplinePeriodResult {
        if (!is_numeric($scoreInput)) {
            throw ValidationException::withMessages([
                'score' => 'La calificación de disciplina debe ser numérica.'
            ]);
        }

        $numScore = (float) $scoreInput;

        // 1. Validar año académico no cerrado
        $academicYear = $enrollment->academicYear;
        if ($academicYear && ($academicYear->status === 'CLOSED' || $academicYear->status === \App\Enums\AcademicYearStatus::CLOSED->value)) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede registrar o modificar la disciplina en un año académico cerrado.'
            ]);
        }

        // 2. Validar que el período pertenezca al año académico de la matrícula
        if ((int) $period->academic_year_id !== (int) $enrollment->academic_year_id) {
            throw ValidationException::withMessages([
                'period' => 'El período no pertenece al año académico de la matrícula.'
            ]);
        }

        // 3. Validar período no cerrado ni inactivo
        if ($period->status === 'CLOSED' || $period->status === 'INACTIVE') {
            throw ValidationException::withMessages([
                'period' => 'No se puede registrar o modificar la disciplina en un período cerrado o inactivo.'
            ]);
        }

        $closing = PeriodClosing::where('period_id', $period->id)->first();
        if ($closing && $closing->grades_closed) {
            throw ValidationException::withMessages([
                'period' => 'Las calificaciones para este período han sido cerradas formalmente.'
            ]);
        }

        // 4. Validar pertenencia institucional mutua
        if ((int) $teacher->institution_id !== (int) $enrollment->institution_id) {
            throw ValidationException::withMessages([
                'institution' => 'El docente no pertenece a la misma institución de la matrícula.'
            ]);
        }

        if ((int) $period->institution_id !== (int) $enrollment->institution_id) {
            throw ValidationException::withMessages([
                'institution' => 'El período no pertenece a la institución de la matrícula.'
            ]);
        }

        // 5. Validar matrícula extemporánea si cuenta con fecha de matrícula registrada
        if ($enrollment->enrollment_date && !$enrollment->wasEnrolledInPeriod($period)) {
            throw ValidationException::withMessages([
                'period' => 'El estudiante no se encontraba matriculado en el período indicado.'
            ]);
        }

        // 6. Validar GradingSystem
        $gradingSystem = $academicYear?->gradingSystem ?? $enrollment->institution?->gradingSystem;
        if (!$gradingSystem) {
            throw ValidationException::withMessages([
                'grading_system' => 'No hay un sistema de calificación configurado para el año académico de la matrícula.'
            ]);
        }

        // 7. Validar rango
        $min = (float) $gradingSystem->min_value;
        $max = (float) $gradingSystem->max_value;
        if ($numScore < $min || $numScore > $max) {
            throw ValidationException::withMessages([
                'score' => "La calificación {$numScore} está fuera del rango permitido ({$min} - {$max})."
            ]);
        }

        // 8. Validar precisión decimal
        $allowedDecimals = (int) ($gradingSystem->decimal_places ?? 2);
        $rawScoreStr = (string) $scoreInput;
        if (strpos($rawScoreStr, '.') !== false) {
            $decimalsCount = strlen(substr(strrchr($rawScoreStr, '.'), 1));
            if ($decimalsCount > $allowedDecimals) {
                throw ValidationException::withMessages([
                    'score' => "La calificación no puede tener más de {$allowedDecimals} decimales."
                ]);
            }
        }

        $roundedScore = round($numScore, $allowedDecimals);

        return DB::transaction(function () use ($enrollment, $period, $teacher, $roundedScore) {
            return DisciplinePeriodResult::updateOrCreate(
                [
                    'enrollment_id' => $enrollment->id,
                    'period_id'     => $period->id,
                ],
                [
                    'institution_id' => $enrollment->institution_id,
                    'teacher_id'     => $teacher->id,
                    'score'          => $roundedScore,
                ]
            );
        });
    }

    /**
     * Calcula automáticamente la definitiva de disciplina para una matrícula
     * siguiendo las reglas institucionales confirmadas.
     *
     * Reglas:
     * 1. Promedio aritmético simple de los períodos exigibles.
     * 2. Si falta una calificación exigible, retorna null y estado Pendiente.
     * 3. No sustituye faltantes por cero ni calcula promedios parciales.
     * 4. Redondea según los decimal_places del GradingSystem institucional.
     */
    public function calculateFinalDiscipline(Enrollment $enrollment): object
    {
        $academicYear = $enrollment->academicYear;
        $gradingSystem = $academicYear?->gradingSystem ?? $enrollment->institution?->gradingSystem;

        $periods = $academicYear
            ? $academicYear->periods()->orderBy('number')->get()
            : Period::where('academic_year_id', $enrollment->academic_year_id)->orderBy('number')->get();

        if ($periods->isEmpty()) {
            return (object) [
                'final_score'      => null,
                'scale_name'       => 'Pendiente',
                'scale'            => null,
                'formatted'        => '—',
                'is_complete'      => false,
                'scores'           => [],
                'exigible_periods' => [],
            ];
        }

        // Determinar períodos exigibles según la lógica real de matrícula
        $exigiblePeriods = $periods;
        if ($enrollment->enrollment_date) {
            $exigiblePeriods = $periods->filter(fn(Period $p) => $enrollment->wasEnrolledInPeriod($p));
        }

        $periodResults = DisciplinePeriodResult::where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy('period_id');

        $scores = [];
        foreach ($periods as $p) {
            $scores[$p->id] = isset($periodResults[$p->id]) ? (float) $periodResults[$p->id]->score : null;
        }

        if ($exigiblePeriods->isEmpty()) {
            return (object) [
                'final_score'      => null,
                'scale_name'       => 'Pendiente',
                'scale'            => null,
                'formatted'        => '—',
                'is_complete'      => false,
                'scores'           => $scores,
                'exigible_periods' => [],
            ];
        }

        // Regla: si falta cualquier nota de los períodos exigibles, la definitiva es Pendiente
        $missingExigible = false;
        foreach ($exigiblePeriods as $p) {
            if (!isset($periodResults[$p->id]) || $periodResults[$p->id]->score === null) {
                $missingExigible = true;
                break;
            }
        }

        $decimals = (int) ($gradingSystem?->decimal_places ?? 1);

        if ($missingExigible) {
            return (object) [
                'final_score'      => null,
                'scale_name'       => 'Pendiente',
                'scale'            => null,
                'formatted'        => 'Pendiente',
                'is_complete'      => false,
                'scores'           => $scores,
                'exigible_periods' => $exigiblePeriods->pluck('id')->toArray(),
            ];
        }

        // Promedio aritmético simple de los períodos exigibles
        $exigibleScores = $exigiblePeriods->map(fn($p) => (float) $periodResults[$p->id]->score);
        $average = $exigibleScores->avg();
        $rounded = round($average, $decimals);

        // Resolver escala institucional
        $scale = null;
        if ($gradingSystem && $gradingSystem->gradingScales) {
            $scale = $gradingSystem->gradingScales->first(function ($s) use ($rounded) {
                return $rounded >= (float) $s->min_score && $rounded <= (float) $s->max_score;
            });

            if (!$scale) {
                $roundedFallback = round($average, 1);
                $scale = $gradingSystem->gradingScales->first(function ($s) use ($roundedFallback) {
                    return $roundedFallback >= (float) $s->min_score && $roundedFallback <= (float) $s->max_score;
                });
            }
        }

        return (object) [
            'final_score'      => $rounded,
            'scale_name'       => $scale?->name,
            'scale'            => $scale,
            'formatted'        => number_format($rounded, $decimals),
            'is_complete'      => true,
            'scores'           => $scores,
            'exigible_periods' => $exigiblePeriods->pluck('id')->toArray(),
        ];
    }
}
