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
            // 1. Obtener el periodo y validaciones básicas bajo lock pesimista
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
                ->with(['courseSubject.subject'])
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

            // Filtrar matrículas aplicables para este período según fecha de matrícula
            $applicableEnrollments = $enrollments->filter(fn (Enrollment $enr) => $enr->wasEnrolledInPeriod($period));

            if ($applicableEnrollments->isEmpty()) {
                throw ValidationException::withMessages([
                    'period_id' => 'No hay estudiantes matriculados activos para este periodo académico.'
                ]);
            }

            // Optimización: Cargar todas las actividades del periodo para todas las asignaciones en UNA SOLA consulta
            $activitiesByAssignment = \App\Models\Activity::whereIn('assignment_id', $assignments->pluck('id'))
                ->where('period_id', $periodId)
                ->active()
                ->get()
                ->groupBy('assignment_id');

            // 4. Validar actividades y porcentajes (Regla 2 y 3)
            $this->validateActivitiesAndPercentages($assignments, $periodId, $activitiesByAssignment);

            // 5. Validar notas faltantes (Regla 4) respetando población aplicable
            $this->validateGradesComplete($assignments, $periodId, $enrollments, $gradingSystem, $activitiesByAssignment, $period);

            // 6. Calcular PERIOD_RESULT (Regla 5)
            $this->calculatePeriodResults($assignments, $periodId);

            // 7. Validar que no haya resultados vacíos (Regla 6) respetando población aplicable
            $this->validatePeriodResultsExist($assignments, $periodId, $enrollments, $activitiesByAssignment, $period);

            // 8. Crear registro de cierre (Regla 7) con población aplicable del período
            $periodClosing = $this->createPeriodClosing($period, $userId, $observations, $applicableEnrollments->count());

            // 9. Cambiar estado del periodo (Regla 8)
            $period->update(['status' => 'CLOSED']);

            // 10. Registrar auditoría (Regla 12)
            $this->logAudit($userId, $periodId, 'PERIOD CLOSED', ['status' => 'ACTIVE'], ['status' => 'CLOSED']);

            // 11. Obtener estudiantes elegibles para recuperación (Regla 15)
            $failedStudents = $this->getRecoveryCandidates($periodId);

            return [
                'period_closing' => $periodClosing,
                'total_students' => $applicableEnrollments->count(),
                'period_results_generated' => PeriodResult::where('period_id', $periodId)->count(),
                'failed_students' => $failedStudents->count(),
                'failed_students_list' => $failedStudents,
            ];
        });
    }

    /**
     * Valida que el periodo esté activo y no haya sido cerrado antes bajo lock pesimista.
     */
    protected function validatePeriod(int $periodId): Period
    {
        $period = Period::where('id', $periodId)
            ->lockForUpdate()
            ->with(['academicYear.gradingSystem'])
            ->firstOrFail();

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
    protected function validateActivitiesAndPercentages($assignments, int $periodId, $activitiesByAssignment): void
    {
        $hasActivities = false;

        foreach ($assignments as $assignment) {
            $activities = $activitiesByAssignment->get($assignment->id, collect());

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
    protected function validateGradesComplete($assignments, int $periodId, $enrollments, $gradingSystem, $activitiesByAssignment, ?Period $period = null): void
    {
        $period ??= Period::find($periodId);

        foreach ($assignments as $assignment) {
            $activities = $activitiesByAssignment->get($assignment->id, collect());

            if ($activities->isEmpty()) {
                continue;
            }

            // F-001: Universo elegible real de la asignación (respeta grupo de rotación o sección)
            $relevantEnrollments = $assignment->getEnrollments($periodId);

            if ($period) {
                $relevantEnrollments = $relevantEnrollments->filter(fn (Enrollment $enr) => $enr->wasEnrolledInPeriod($period));
            }

            if ($relevantEnrollments->isEmpty()) {
                continue;
            }

            // F-006: Carga en lote para evitar N+1
            $grades = \App\Models\Grade::whereIn('activity_id', $activities->pluck('id'))
                ->whereIn('enrollment_id', $relevantEnrollments->pluck('id'))
                ->get()
                ->groupBy('activity_id');

            foreach ($activities as $activity) {
                $activityGrades = $grades->get($activity->id, collect())->keyBy('enrollment_id');

                foreach ($relevantEnrollments as $enrollment) {
                    $grade = $activityGrades->get($enrollment->id);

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
    protected function validatePeriodResultsExist($assignments, int $periodId, $enrollments, $activitiesByAssignment, ?Period $period = null): void
    {
        $period ??= Period::find($periodId);

        foreach ($assignments as $assignment) {
            $activities = $activitiesByAssignment->get($assignment->id, collect());

            if ($activities->isEmpty()) {
                continue;
            }

            // Obtener los estudiantes que realmente pertenecen a esta asignación
            $relevantEnrollments = $assignment->getEnrollments($periodId);

            if ($period) {
                $relevantEnrollments = $relevantEnrollments->filter(fn (Enrollment $enr) => $enr->wasEnrolledInPeriod($period));
            }

            if ($relevantEnrollments->isEmpty()) {
                continue;
            }

            // F-006: Consulta en lote
            $results = PeriodResult::whereIn('enrollment_id', $relevantEnrollments->pluck('id'))
                ->where('period_id', $periodId)
                ->where('course_subject_id', $assignment->course_subject_id)
                ->get()
                ->keyBy('enrollment_id');

            foreach ($relevantEnrollments as $enrollment) {
                $result = $results->get($enrollment->id);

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
    protected function createPeriodClosing(Period $period, int $userId, ?string $observations, int $totalStudents): PeriodClosing
    {
        $totalResults = PeriodResult::where('period_id', $period->id)->count();

        return PeriodClosing::create([
            'institution_id'          => $period->institution_id,
            'period_id'               => $period->id,
            'closed_by'               => $userId,
            'closed_at'               => now(),
            'observations'            => $observations,
            'total_students'          => $totalStudents,
            'total_results_generated' => $totalResults,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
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
        DB::transaction(function () use ($period) {
            $lockedPeriod = Period::where('id', $period->id)
                ->lockForUpdate()
                ->with('academicYear')
                ->firstOrFail();

            if ($lockedPeriod->status !== 'CLOSED') {
                throw ValidationException::withMessages([
                    'period_id' => "El periodo no está cerrado. Estado actual: {$lockedPeriod->status}"
                ]);
            }

            if ($lockedPeriod->academicYear?->status === 'CLOSED') {
                throw ValidationException::withMessages([
                    'period_id' => 'No se puede reabrir un período perteneciente a un año académico cerrado.'
                ]);
            }

            // Validar que no exista otro período ACTIVE en el mismo año académico
            $activePeriod = Period::where('academic_year_id', $lockedPeriod->academic_year_id)
                ->where('status', 'ACTIVE')
                ->where('id', '!=', $lockedPeriod->id)
                ->first();

            if ($activePeriod) {
                throw ValidationException::withMessages([
                    'period_id' => "Ya existe un período activo ({$activePeriod->name}) en este año académico. Ciérralo antes de reabrir otro."
                ]);
            }

            $userId = Auth::id() ?? 1;

            // Eliminar el registro de cierre
            $lockedPeriod->periodClosing()->delete();

            // Reabrir el periodo
            $lockedPeriod->update([
                'status'    => 'ACTIVE',
                'is_active' => true,
            ]);

            // Registrar auditoría de reapertura
            $this->logAudit($userId, $lockedPeriod->id, 'PERIOD REOPENED', ['status' => 'CLOSED'], ['status' => 'ACTIVE']);
        });
    }
}
