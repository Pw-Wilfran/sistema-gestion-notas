<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Grade;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeService
{
    protected PeriodResultService $periodResultService;

    public function __construct(PeriodResultService $periodResultService)
    {
        $this->periodResultService = $periodResultService;
    }

    /**
     * Guarda masivamente calificaciones validando la coherencia institucional, 
     * académica y de periodo, de manera atómica (fail-fast).
     */
    public function bulkStore(Activity $activity, array $grades, int $teacherUserId, int $institutionId): int
    {
        return DB::transaction(function () use ($activity, $grades, $teacherUserId, $institutionId) {
            // 1. Bloquear y validar el periodo bajo lock pesimista
            $period = Period::where('id', $activity->period_id)
                ->lockForUpdate()
                ->with('periodClosing')
                ->firstOrFail();

            if ($period->institution_id !== $institutionId) {
                throw ValidationException::withMessages(['period' => 'Inconsistencia institucional en el periodo.']);
            }

            if (!$period->is_active || $period->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['period' => 'El periodo académico está inactivo o cerrado.']);
            }

            if ($period->periodClosing && $period->periodClosing->grades_closed) {
                throw ValidationException::withMessages(['period' => 'El registro de calificaciones para este periodo está cerrado.']);
            }

            // 2. Autorización: la actividad debe pertenecer a una asignación del docente o admin
            $assignment = $activity->assignment()->with(['teacher', 'academicYear.gradingSystem'])->firstOrFail();

            $teacher = $assignment->teacher;
            if ($teacher->user_id !== $teacherUserId) {
                $user = User::find($teacherUserId);
                if (!$user || !$user->isAdmin()) {
                    throw ValidationException::withMessages([
                        'assignment' => 'No tienes permiso para calificar en esta asignación.',
                    ]);
                }
            }

            if ($assignment->institution_id !== $institutionId) {
                throw ValidationException::withMessages(['institution' => 'Inconsistencia institucional.']);
            }

            if (!$assignment->is_active) {
                throw ValidationException::withMessages(['assignment' => 'La asignación académica no está activa.']);
            }

            if ($period->academic_year_id !== $assignment->academic_year_id) {
                throw ValidationException::withMessages(['period' => 'Inconsistencia de año académico en el periodo.']);
            }

            // 3. Validación de Enrollments respetando grupos de rotación y vigencia temporal (Fail-fast atómico)
            $validEnrollments = $assignment->getEnrollments($period->id);
            if ($period) {
                $validEnrollments = $validEnrollments->filter(fn (Enrollment $enr) => $enr->wasEnrolledInPeriod($period));
            }
            $validEnrollmentIds = $validEnrollments->pluck('id')->toArray();
            $requestedEnrollmentIds = collect($grades)->pluck('enrollment_id')->unique()->toArray();

            $invalidIds = array_diff($requestedEnrollmentIds, $validEnrollmentIds);

            if (!empty($invalidIds)) {
                throw ValidationException::withMessages([
                    'enrollments' => 'Uno o más estudiantes son inválidos (fuera de sección, año, tenant, rotación o inactivos). IDs inválidos: ' . implode(', ', $invalidIds),
                ]);
            }

            // 4. Validación de rango numérico contra GradingSystem
            $gradingSystem = $assignment->academicYear?->gradingSystem;
            if ($gradingSystem) {
                foreach ($grades as $gradeData) {
                    $val = (float) $gradeData['value'];
                    if ($val < $gradingSystem->min_value || $val > $gradingSystem->max_value) {
                        throw ValidationException::withMessages([
                            'grades' => "La nota {$val} está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                        ]);
                    }
                }
            }

            // 5. Bulk Persist (Upsert)
            $upsertData = [];
            $now = now()->toDateTimeString();

            foreach ($grades as $gradeData) {
                $upsertData[] = [
                    'institution_id' => $institutionId,
                    'enrollment_id'  => $gradeData['enrollment_id'],
                    'activity_id'    => $activity->id,
                    'graded_by'      => $teacherUserId,
                    'value'          => $gradeData['value'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }

            if (!empty($upsertData)) {
                Grade::upsert(
                    $upsertData,
                    ['enrollment_id', 'activity_id'],
                    ['value', 'graded_by', 'updated_at']
                );
            }

            // 6. Recalcular resultados del periodo atómicamente
            $this->periodResultService->calculateForAssignment($assignment->id, $period->id, true);

            return count($upsertData);
        });
    }
}
