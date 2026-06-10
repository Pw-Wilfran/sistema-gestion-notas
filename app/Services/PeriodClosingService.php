<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Audit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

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
    public function close(int $periodId, int $userId, ?string $observations = null): PeriodClosing
    {
        return DB::transaction(function () use ($periodId, $userId, $observations) {
            // 1. Obtener el periodo y validar que no esté cerrado
            $period = Period::with(['academicYear.gradingSystem'])->findOrFail($periodId);

            // Regla 1: No cerrar dos veces
            if ($period->status === 'CLOSED') {
                throw new BusinessException('El periodo ya se encuentra cerrado.');
            }

            // Regla 2: El período debe pertenecer a un año activo
            if (!$period->academicYear || $period->academicYear->status !== 'ACTIVE') {
                throw new BusinessException('El año académico del período no está activo.');
            }

            // Obtener el sistema de calificación
            $gradingSystem = $period->academicYear->gradingSystem;
            if (!$gradingSystem) {
                throw new BusinessException('No hay sistema de calificación configurado para este año académico.');
            }

            // 2. Obtener todas las asignaciones activas del año
            $assignments = AcademicAssignment::where('academic_year_id', $period->academic_year_id)
                ->with('courseSubject')
                ->active()
                ->get();

            // Regla 3: Debe existir al menos una actividad
            $totalActivities = 0;
            foreach ($assignments as $assignment) {
                $totalActivities += \App\Models\Activity::where('assignment_id', $assignment->id)
                    ->where('period_id', $periodId)
                    ->active()
                    ->count();
            }
            if ($totalActivities === 0) {
                throw new BusinessException('No hay actividades registradas para este período.');
            }

            // 3. Obtener todas las matrículas activas
            $enrollments = Enrollment::where('academic_year_id', $period->academic_year_id)
                ->where('status', 'ACTIVE')
                ->with('student')
                ->get();
            $totalStudents = $enrollments->count();
            if ($totalStudents === 0) {
                throw new BusinessException('No hay estudiantes matriculados para este año académico.');
            }

            // Regla 4: No deben existir actividades sin notas
            // Regla 5: Todas las notas deben estar dentro del rango permitido
            $this->validateActivitiesAndGrades($assignments, $periodId, $enrollments, $gradingSystem);

            // 4. Calcular PeriodResult para todas las asignaciones y estudiantes
            $totalResultsGenerated = 0;
            foreach ($assignments as $assignment) {
                $this->resultService->calculateForAssignment($assignment->id, $periodId);
                // Cuenta los resultados generados para esta asignación
                $totalResultsGenerated += \App\Models\PeriodResult::where('period_id', $periodId)
                    ->where('course_subject_id', $assignment->course_subject_id)
                    ->count();
            }

            // 5. Marcar el período como cerrado
            $period->update(['status' => 'CLOSED']);

            // 6. Crear registro de cierre
            $periodClosing = PeriodClosing::create([
                'period_id'            => $periodId,
                'closed_by'            => $userId,
                'closed_at'            => now(),
                'observations'         => $observations,
                'total_students'       => $totalStudents,
                'total_results_generated' => $totalResultsGenerated,
            ]);

            // 7. Registrar auditoría
            Audit::create([
                'user_id'        => $userId,
                'affected_table' => 'periods',
                'action'         => 'PERIOD CLOSED',
                'old_data'       => ['status' => 'ACTIVE'],
                'new_data'       => ['status' => 'CLOSED', 'period_id' => $periodId],
                'created_at'     => now(),
                'ip_address'     => Request::ip(),
            ]);

            return $periodClosing;
        });
    }

    /**
     * Valida actividades y notas antes del cierre.
     */
    protected function validateActivitiesAndGrades($assignments, int $periodId, $enrollments, $gradingSystem): void
    {
        foreach ($assignments as $assignment) {
            $activities = \App\Models\Activity::where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->active()
                ->get();

            foreach ($activities as $activity) {
                foreach ($enrollments as $enrollment) {
                    $grade = \App\Models\Grade::where('enrollment_id', $enrollment->id)
                        ->where('activity_id', $activity->id)
                        ->first();

                    // Regla 4: No deben existir actividades sin notas
                    if (!$grade) {
                        throw new BusinessException(
                            "El estudiante {$enrollment->student?->user?->name} no tiene nota para la actividad: {$activity->name}"
                        );
                    }

                    // Regla 5: Todas las notas deben estar dentro del rango permitido
                    if ($grade->value < $gradingSystem->min_value || $grade->value > $gradingSystem->max_value) {
                        throw new BusinessException(
                            "La nota para el estudiante {$enrollment->student?->user?->name} en la actividad {$activity->name} está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                        );
                    }
                }
            }
        }
    }

    /**
     * Reabre un periodo cerrado.
     */
    public function reopen(Period $period): void
    {
        if ($period->status !== 'CLOSED') {
            throw new BusinessException('El periodo no está cerrado.');
        }

        DB::transaction(function () use ($period) {
            // Eliminar el registro de cierre
            $period->periodClosing()->delete();
            // Reabrir el periodo
            $period->update(['status' => 'ACTIVE']);

            // Registrar auditoría de reapertura
            Audit::create([
                'user_id'        => Auth::id() ?? 1,
                'affected_table' => 'periods',
                'action'         => 'PERIOD REOPENED',
                'old_data'       => ['status' => 'CLOSED'],
                'new_data'       => ['status' => 'ACTIVE', 'period_id' => $period->id],
                'created_at'     => now(),
                'ip_address'     => Request::ip(),
            ]);
        });
    }
}
