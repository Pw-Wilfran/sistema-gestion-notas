<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Audit;
use App\Models\PeriodResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;

class PeriodClosingService
{
    protected PeriodResultService $resultService;

    public function __construct(PeriodResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * Realiza el cierre de un periodo con todas las validaciones de negocio.
     */
    public function close(int $periodId, int $userId, ?string $observations = null): array
    {
        return DB::transaction(function () use ($periodId, $userId, $observations) {
            // 1. Obtener el periodo y validaciones básicas
            $period = $this->validatePeriod($periodId);
            $academicYear = $period->academicYear;
            $gradingSystem = $academicYear->gradingSystem;

            if (!$gradingSystem) {
                throw ValidationException::withMessages([
                    'period_id' => 'No hay sistema de calificación configurado para este año académico.'
                ]);
            }

            // 2. Obtener datos necesarios
            $assignments = AcademicAssignment::where('academic_year_id', $academicYear->id)
                ->with('courseSubject')
                ->active()
                ->get();

            $enrollments = Enrollment::where('academic_year_id', $academicYear->id)
                ->where('status', 'ACTIVE')
                ->with('student.user')
                ->get();

            // 3. Validar que haya estudiantes
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages([
                    'period_id' => 'No hay estudiantes matriculados activos para este año académico.'
                ]);
            }

            // 4. Validar actividades y porcentajes (Regla 2 y 3)
            $this->validateActivitiesAndPercentages($assignments, $periodId);

            // 5. Validar notas faltantes (Regla 4)
            $this->validateGradesComplete($assignments, $periodId, $enrollments, $gradingSystem);

            // 6. Calcular PERIOD_RESULT (Regla 5)
            $this->calculatePeriodResults($assignments, $periodId);

            // 7. Validar que no haya resultados vacíos (Regla 6)
            $this->validatePeriodResultsExist($assignments, $periodId, $enrollments);

            // 8. Crear registro de cierre (Regla 7)
            $periodClosing = $this->createPeriodClosing($periodId, $userId, $observations, $enrollments->count());

            // 9. Cambiar estado del periodo (Regla 8)
            $period->update(['status' => 'CLOSED']);

            // 10. Registrar auditoría (Regla 12)
            $this->logAudit($userId, $periodId, 'PERIOD CLOSED', ['status' => 'ACTIVE'], ['status' => 'CLOSED']);

            // 11. Obtener estudiantes elegibles para recuperación (Regla 15)
            $failedStudents = $this->getRecoveryCandidates($periodId);

            return [
                'period_closing' => $periodClosing,
                'total_students' => $enrollments->count(),
                'period_results_generated' => PeriodResult::where('period_id', $periodId)->count(),
                'failed_students' => $failedStudents->count(),
                'failed_students_list' => $failedStudents,
            ];
        });
    }

    /**
     * Valida que el periodo esté activo y no haya sido cerrado antes.
     */
    protected function validatePeriod(int $periodId): Period
    {
        $period = Period::with(['academicYear'])->findOrFail($periodId);

        // Regla 1: Solo cerrar periodos ACTIVE
        if ($period->status !== 'ACTIVE') {
            throw ValidationException::withMessages([
                'period_id' => "El periodo no está activo. Estado actual: {$period->status}"
            ]);
        }

        // Regla 13: Idempotencia - No cerrar dos veces
        $existingClosing = PeriodClosing::where('period_id', $periodId)->exists();
        if ($existingClosing) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo ya ha sido cerrado anteriormente.'
            ]);
        }

        return $period;
    }

    /**
     * Valida que las actividades existan y sus porcentajes sumen 100%.
     */
    protected function validateActivitiesAndPercentages($assignments, int $periodId): void
    {
        $hasActivities = false;

        foreach ($assignments as $assignment) {
            $activities = \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->get();

            if ($activities->isEmpty()) {
                continue;
            }

            $hasActivities = true;

            // Validar porcentajes
            $totalPercentage = $activities->sum('percentage');

            if ($totalPercentage != 100) {
                $activityDetails = $activities->map(function ($act) {
                    return "{$act->name} ({$act->percentage}%)";
                })->implode(', ');

                throw ValidationException::withMessages([
                    'period_id' => "Las actividades de la asignación {$assignment->id} suman {$totalPercentage}% pero deben sumar 100%. Actividades: {$activityDetails}"
                ]);
            }
        }

        // Regla 2: Debe haber actividades
        if (!$hasActivities) {
            throw ValidationException::withMessages([
                'period_id' => 'No hay actividades registradas para este periodo.'
            ]);
        }
    }

    /**
     * Valida que todas las notas estén completas y dentro del rango.
     */
    protected function validateGradesComplete($assignments, int $periodId, $enrollments, $gradingSystem): void
    {
        foreach ($assignments as $assignment) {
            $activities = \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->get();

            foreach ($activities as $activity) {
                // Only check enrollments in this assignment's section!
                $relevantEnrollments = $enrollments->filter(fn($e) => $e->section_id === $assignment->section_id);
                foreach ($relevantEnrollments as $enrollment) {
                    $grade = \App\Models\Grade::where('enrollment_id', $enrollment->id)
                        ->where('activity_id', $activity->id)
                        ->first();

                    // Regla 4: No deben existir actividades sin notas
                    if (!$grade) {
                        throw ValidationException::withMessages([
                            'period_id' => "El estudiante {$enrollment->student?->user?->full_name} (ID: {$enrollment->id}) no tiene nota para la actividad '{$activity->name}' (ID: {$activity->id})."
                        ]);
                    }

                    // Validar que la nota esté dentro del rango
                    if ($grade->value < $gradingSystem->min_value || $grade->value > $gradingSystem->max_value) {
                        throw ValidationException::withMessages([
                            'period_id' => "La nota para el estudiante {$enrollment->student?->user?->full_name} en la actividad '{$activity->name}' está fuera del rango ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Calcula los resultados del periodo.
     */
    protected function calculatePeriodResults($assignments, int $periodId): void
    {
        foreach ($assignments as $assignment) {
            try {
                $this->resultService->calculateForAssignment($assignment->id, $periodId, skipValidation: true);
            } catch (\Exception $e) {
                // Si no hay actividades para esta asignación, continuar
            }
        }
    }

    /**
     * Valida que existan PeriodResult para todos los estudiantes y materias.
     */
    protected function validatePeriodResultsExist($assignments, int $periodId, $enrollments): void
    {
        foreach ($assignments as $assignment) {
            $hasActivities = \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->exists();

            if (!$hasActivities) {
                continue;
            }

            // Obtener los estudiantes que realmente pertenecen a esta asignación
            $relevantEnrollments = $assignment->getEnrollments();
            foreach ($relevantEnrollments as $enrollment) {
                $result = PeriodResult::where('enrollment_id', $enrollment->id)
                    ->where('period_id', $periodId)
                    ->where('course_subject_id', $assignment->course_subject_id)
                    ->first();

                if (!$result) {
                    throw ValidationException::withMessages([
                        'period_id' => "No se generó el resultado para el estudiante {$enrollment->student?->user?->full_name} en la materia {$assignment->courseSubject?->subject?->name}."
                    ]);
                }
            }
        }
    }

    /**
     * Crea el registro de cierre.
     */
    protected function createPeriodClosing(int $periodId, int $userId, ?string $observations, int $totalStudents): PeriodClosing
    {
        $totalResults = PeriodResult::where('period_id', $periodId)->count();

        return PeriodClosing::create([
            'period_id'            => $periodId,
            'closed_by'            => $userId,
            'closed_at'            => now(),
            'observations'         => $observations,
            'total_students'       => $totalStudents,
            'total_results_generated' => $totalResults,
        ]);
    }

    /**
     * Obtiene los estudiantes elegibles para recuperación.
     */
    protected function getRecoveryCandidates(int $periodId): \Illuminate\Support\Collection
    {
        return PeriodResult::where('period_id', $periodId)
            ->where('approval_status', 'FAILED')
            ->with(['enrollment.student.user', 'courseSubject.subject'])
            ->get()
            ->map(function ($result) {
                return [
                    'enrollment_id' => $result->enrollment_id,
                    'student_name' => $result->enrollment?->student?->user?->full_name,
                    'course_subject_id' => $result->course_subject_id,
                    'subject_name' => $result->courseSubject?->subject?->name,
                    'previous_score' => $result->subject_average,
                ];
            });
    }

    /**
     * Registra una auditoría.
     */
    protected function logAudit(int $userId, int $periodId, string $action, array $oldData, array $newData): void
    {
        Audit::create([
            'user_id'        => $userId,
            'affected_table' => 'periods',
            'action'         => $action,
            'old_data'       => $oldData,
            'new_data'       => array_merge($newData, ['period_id' => $periodId]),
            'created_at'     => now(),
            'ip_address'     => Request::ip(),
        ]);
    }

    /**
     * Reabre un periodo cerrado.
     */
    public function reopen(Period $period): void
    {
        if ($period->status !== 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo no está cerrado.'
            ]);
        }

        if ($period->academicYear?->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se puede reabrir un período perteneciente a un año académico cerrado.'
            ]);
        }

        DB::transaction(function () use ($period) {
            $userId = Auth::id() ?? 1;

            // Eliminar el registro de cierre
            $period->periodClosing()->delete();

            // Reabrir el periodo
            $period->update(['status' => 'ACTIVE']);

            // Registrar auditoría de reapertura
            $this->logAudit($userId, $period->id, 'PERIOD REOPENED', ['status' => 'CLOSED'], ['status' => 'ACTIVE']);
        });
    }
}
