<?php

namespace App\Services;

use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\GradingScale;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodResultService
{
    protected GradeCalculationService $calculationService;

    public function __construct(GradeCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Calcula y guarda los resultados para todo un periodo académico.
     * Solo procesa las asignaciones que tienen actividades en este periodo.
     */
    public function calculateForPeriod(int $periodId): void
    {
        $period = Period::findOrFail($periodId);
        $this->ensurePeriodIsOpenForCalculations($period);

        // Obtener todas las asignaciones activas del año académico
        $allAssignments = AcademicAssignment::where('academic_year_id', $period->academic_year_id)
            ->active()
            ->get();

        if ($allAssignments->isEmpty()) {
            throw ValidationException::withMessages([
                'period_id' => 'No hay asignaciones académicas activas para este periodo.'
            ]);
        }

        // Filtrar solo las asignaciones que tienen actividades en este periodo
        $assignmentsWithActivities = $allAssignments->filter(function($assignment) use ($periodId) {
            return \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->exists();
        });

        if ($assignmentsWithActivities->isEmpty()) {
            // Mostrar información útil si no hay asignaciones con actividades en este periodo
            $allActivityAssignments = \App\Models\Activity::whereIn('assignment_id', $allAssignments->pluck('id'))
                ->active()
                ->distinct()
                ->pluck('assignment_id');
            
            $periodsWithActivities = \App\Models\Activity::whereIn('assignment_id', $allAssignments->pluck('id'))
                ->active()
                ->distinct()
                ->pluck('period_id')
                ->unique()
                ->implode(', ');

            throw ValidationException::withMessages([
                'period_id' => "⚠️ No hay asignaciones con actividades para el PERIODO {$periodId}. Periodos con actividades: {$periodsWithActivities}."
            ]);
        }

        DB::transaction(function () use ($period, $assignmentsWithActivities) {
            foreach ($assignmentsWithActivities as $assignment) {
                $this->calculateForAssignment($assignment->id, $period->id, skipValidation: false);
            }
        });
    }

    /**
     * Calcula y guarda los resultados del periodo para un grupo entero (sección) en una materia.
     */
    public function calculateForAssignment(int $assignmentId, int $periodId, bool $skipValidation = false): void
    {
        $assignment = AcademicAssignment::with(['academicYear.gradingSystem', 'section', 'courseSubject'])->findOrFail($assignmentId);
        $period = Period::findOrFail($periodId);

        if (!$skipValidation) {
            $this->ensurePeriodIsOpenForCalculations($period);
            $this->ensurePeriodBelongsToAssignment($period, $assignment);
            // Validar que las actividades sumen 100%
            $this->validateActivityPercentages($assignment->id, $period->id);
        }

        $gradingSystem = $assignment->academicYear->gradingSystem;
        if (!$gradingSystem) {
            throw ValidationException::withMessages([
                'period_id' => 'No hay un sistema de calificación configurado para este año académico.'
            ]);
        }

        // Obtener todos los estudiantes matriculados en esta asignación (soporta grupos de rotación)
        $enrollments = $assignment->getEnrollments($period->id);

        if ($enrollments->isEmpty()) {
            throw ValidationException::withMessages([
                'assignment_id' => 'No hay estudiantes matriculados en este grupo.'
            ]);
        }

        // 1. Cargar actividades activas de la asignación para el periodo (UNA SOLA CONSULTA)
        $activities = \App\Models\Activity::where('assignment_id', $assignment->id)
            ->where('period_id', $period->id)
            ->active()
            ->get();

        if ($activities->isEmpty()) {
            return; // No hay actividades para este periodo
        }

        $enrollmentIds = $enrollments->pluck('id')->all();

        // 2. Cargar notas de todos los estudiantes para estas actividades (UNA SOLA CONSULTA)
        $grades = \App\Models\Grade::whereIn('activity_id', $activities->pluck('id'))
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get()
            ->groupBy('enrollment_id');

        // 3. Cargar recuperaciones para esta asignación y periodo (UNA SOLA CONSULTA)
        $recoveries = \App\Models\Recovery::where('assignment_id', $assignment->id)
            ->where('period_id', $period->id)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get()
            ->keyBy('enrollment_id');

        // 4. Cargar escalas de calificación del sistema (UNA SOLA CONSULTA)
        $gradingScales = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->orderBy('min_score')
            ->get();

        $passingScore = (float) ($gradingSystem->passing_score ?? $assignment->courseSubject?->passing_score ?? 3.0);
        $decimalPlaces = (int) ($gradingSystem->decimal_places ?? 2);

        DB::transaction(function () use (
            $enrollments,
            $assignment,
            $period,
            $activities,
            $grades,
            $recoveries,
            $gradingScales,
            $passingScore,
            $decimalPlaces
        ) {
            foreach ($enrollments as $enrollment) {
                $studentGrades = $grades->get($enrollment->id, collect())->keyBy('activity_id');

                // Verificar que existan notas para todas las actividades del periodo
                $hasAllGrades = true;
                foreach ($activities as $activity) {
                    if (!$studentGrades->has($activity->id)) {
                        $hasAllGrades = false;
                        break;
                    }
                }

                if (!$hasAllGrades) {
                    continue; // No calculamos si faltan notas
                }

                // Calcular promedio con el servicio oficial
                $average = $this->calculationService->calculateSubjectAverageFromPreloaded(
                    $activities,
                    $studentGrades
                );

                // Verificar si existe recuperación y si su nota es superior
                $recovery = $recoveries->get($enrollment->id);
                if ($recovery && (float) $recovery->final_score > $average) {
                    $average = (float) $recovery->final_score;
                }

                // Buscar escala de calificación
                $scale = $gradingScales->first(function ($s) use ($average) {
                    return $s->min_score <= $average && $s->max_score >= $average;
                });

                // Determinar estado de aprobación
                $approvalStatus = $average >= $passingScore ? 'APPROVED' : 'FAILED';

                // Guardar o actualizar el resultado
                PeriodResult::updateOrCreate(
                    [
                        'enrollment_id'     => $enrollment->id,
                        'period_id'         => $period->id,
                        'course_subject_id' => $assignment->course_subject_id,
                    ],
                    [
                        'institution_id'   => $enrollment->institution_id,
                        'grading_scale_id' => $scale?->id,
                        'subject_average'  => round($average, $decimalPlaces),
                        'approval_status'  => $approvalStatus,
                    ]
                );
            }
        });
    }

    /**
     * Calcula y guarda los resultados para todas las materias de una sección (grupo).
     * Solo procesa las asignaciones que tienen actividades en este periodo.
     */
    public function calculateForSection(int $sectionId, int $periodId): void
    {
        $section = Section::findOrFail($sectionId);
        $period = Period::findOrFail($periodId);

        if ($period->academic_year_id !== $section->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El período no pertenece al año académico de la sección.',
            ]);
        }
        
        $this->ensurePeriodIsOpenForCalculations($period);

        // Obtener todas las asignaciones activas de la sección
        $allAssignments = AcademicAssignment::where('section_id', $sectionId)
            ->active()
            ->get();

        if ($allAssignments->isEmpty()) {
            throw ValidationException::withMessages([
                'section_id' => 'No hay materias asignadas a este grupo.'
            ]);
        }

        // Filtrar solo las asignaciones que tienen actividades en este periodo
        $assignmentsWithActivities = $allAssignments->filter(function($assignment) use ($periodId) {
            $hasActivities = \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->exists();

            if (!$hasActivities) {
                return false;
            }

            // Si es una materia de rotación pero no tiene estudiantes elegibles en este período,
            // no debe procesarse ni bloquear la consolidación de las demás asignaciones válidas.
            if ($assignment->isRotationSubject() && $assignment->getEnrollments($periodId)->isEmpty()) {
                return false;
            }

            return true;
        });

        if ($assignmentsWithActivities->isEmpty()) {
            $periodsWithActivities = \App\Models\Activity::whereIn('assignment_id', $allAssignments->pluck('id'))
                ->active()
                ->distinct()
                ->pluck('period_id')
                ->unique()
                ->implode(', ');

            throw ValidationException::withMessages([
                'section_id' => "⚠️ No hay asignaciones con actividades para el PERIODO {$periodId}. Periodos con actividades: {$periodsWithActivities}."
            ]);
        }

        DB::transaction(function () use ($assignmentsWithActivities, $periodId) {
            foreach ($assignmentsWithActivities as $assignment) {
                $this->calculateForAssignment($assignment->id, $periodId, skipValidation: false);
            }
        });
    }

    /**
     * Valida que las actividades de una asignación para un periodo sumen exactamente 100%.
     */
    private function validateActivityPercentages(int $assignmentId, int $periodId): void
    {
        // Primero, verifica si la asignación tiene actividades activas para el periodo
        $activities = \App\Models\Activity::where('assignment_id', $assignmentId)
            ->where('period_id', $periodId)
            ->active()
            ->get();

        if ($activities->isEmpty()) {
            // Verifica si hay actividades en general para ayudar con debug
            $allActivities = \App\Models\Activity::where('assignment_id', $assignmentId)
                ->active()
                ->get();

            if ($allActivities->isEmpty()) {
                throw ValidationException::withMessages([
                    'assignment_id' => 'No hay actividades activas para esta asignación.'
                ]);
            } else {
                $periodsFound = $allActivities->pluck('period_id')->unique()->implode(', ');
                $activityDetails = $allActivities->map(function($act) {
                    return "ID {$act->id}: '{$act->name}' - Periodo {$act->period_id} - {$act->percentage}%";
                })->implode(' | ');
                
                throw ValidationException::withMessages([
                    'assignment_id' => "⚠️ No hay actividades para el PERIODO {$periodId}. Periodos que SÍ tienen actividades: {$periodsFound}. \n📋 Lista de actividades: {$activityDetails}."
                ]);
            }
        }

        $totalPercentage = $activities->sum('percentage');

        if ($totalPercentage != 100) {
            // Información útil para debug
            $activityDetails = $activities->map(function($act) {
                return "{$act->id}: {$act->name} ({$act->percentage}%)";
            })->implode(', ');

            throw ValidationException::withMessages([
                'assignment_id' => "El total de porcentajes de las actividades para el periodo {$periodId} es {$totalPercentage}%, debe ser exactamente 100%. Actividades: {$activityDetails}."
            ]);
        }
    }

    /**
     * Valida que el periodo esté disponible para cálculos.
     */
    private function ensurePeriodIsOpenForCalculations(Period $period): void
    {
        if (!in_array($period->status, ['ACTIVE', 'CLOSING'])) {
            throw ValidationException::withMessages([
                'period_id' => "El periodo no permite cálculos en su estado actual: {$period->status}."
            ]);
        }
    }

    /**
     * Valida que el periodo pertenezca al año académico de la asignación.
     */
    private function ensurePeriodBelongsToAssignment(Period $period, AcademicAssignment $assignment): void
    {
        if ($period->academic_year_id !== $assignment->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo no pertenece al año académico de la asignación.'
            ]);
        }
    }

    /**
     * Calcula y guarda el resultado para un estudiante individual en una materia.
     */
    private function calculateAndStoreSingle(Enrollment $enrollment, AcademicAssignment $assignment, Period $period, $gradingSystem): void
    {
        // 1. Obtener todas las actividades activas de la asignación para el periodo
        $activities = \App\Models\Activity::where('assignment_id', $assignment->id)
            ->where('period_id', $period->id)
            ->active()
            ->get();

        if ($activities->isEmpty()) {
            return; // No hay actividades para este periodo
        }

        // 2. Verificar que existan notas para todas las actividades del periodo
        $hasAllGrades = true;
        $missingActivities = [];
        
        foreach ($activities as $activity) {
            $hasGrade = \App\Models\Grade::where('enrollment_id', $enrollment->id)
                ->where('activity_id', $activity->id)
                ->exists();
            
            if (!$hasGrade) {
                $hasAllGrades = false;
                $missingActivities[] = $activity->name;
            }
        }

        if (!$hasAllGrades) {
            return; // No calculamos si faltan notas
        }

        // 3. Calcular el promedio
        $average = $this->calculationService->calculateSubjectAverage(
            $enrollment->id,
            $assignment->id,
            $period->id
        );

        // 3. Verificar si existe una recuperación
        $recovery = \App\Models\Recovery::where('enrollment_id', $enrollment->id)
            ->where('assignment_id', $assignment->id)
            ->where('period_id', $period->id)
            ->first();

        // Si existe recuperación y es mayor, usamos ese promedio
        if ($recovery && $recovery->final_score > $average) {
            $average = $recovery->final_score;
        }

        // 4. Buscar escala de calificación
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $average)
            ->where('max_score', '>=', $average)
            ->first();

        // 5. Determinar estado de aprobación
        $passingScore = (float) ($gradingSystem->passing_score ?? $assignment->courseSubject?->passing_score ?? 3.0);
        $approvalStatus = $average >= $passingScore ? 'APPROVED' : 'FAILED';

        // 6. Guardar o actualizar el resultado
        PeriodResult::updateOrCreate(
            [
                'enrollment_id'     => $enrollment->id,
                'period_id'         => $period->id,
                'course_subject_id' => $assignment->course_subject_id,
            ],
            [
                'institution_id'   => $enrollment->institution_id,
                'grading_scale_id' => $scale?->id,
                'subject_average'  => round($average, $gradingSystem->decimal_places ?? 2),
                'approval_status'  => $approvalStatus,
            ]
        );
    }
}
