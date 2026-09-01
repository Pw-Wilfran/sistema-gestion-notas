<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Grade;
use App\Enums\AcademicYearStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class ActivityGradebookService
{
    protected PeriodResultService $periodResultService;

    public function __construct(PeriodResultService $periodResultService)
    {
        $this->periodResultService = $periodResultService;
    }

    /**
     * Obtiene el listado completo de estudiantes para una actividad, con su nota si existe.
     */
    public function getGradebook(Activity $activity)
    {
        $this->validateOwnership($activity);

        $enrollments = $activity->assignment->getEnrollments();
        $grades = Grade::where('activity_id', $activity->id)
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->keyBy('enrollment_id');

        $students = $enrollments->map(function ($enrollment) use ($grades) {
            $grade = $grades->get($enrollment->id);
            $user = $enrollment->student->user;
            
            return [
                'enrollment_id' => $enrollment->id,
                'first_name'    => $user->first_name,
                'last_name'     => $user->last_name,
                'full_name'     => $user->full_name, // Accesor que ya tienes definido en el modelo User
                'value'         => $grade ? (float) $grade->value : null,
            ];
        });

        // Ordenamos alfabéticamente por apellidos y nombres
        $students = $students->sortBy([
            ['last_name', 'asc'],
            ['first_name', 'asc']
        ])->values();

        $gradingSystem = $activity->assignment->academicYear->gradingSystem;

        return [
            'activity' => [
                'id'         => $activity->id,
                'name'       => $activity->name,
                'percentage' => $activity->percentage,
                'due_date'   => $activity->due_date,
            ],
            'grading_config' => [
                'min_value'     => $gradingSystem ? (float) $gradingSystem->min_value : 0.0,
                'max_value'     => $gradingSystem ? (float) $gradingSystem->max_value : 5.0,
                'passing_score' => $activity->assignment->courseSubject->passing_score ?? $gradingSystem?->passing_score ?? 3.0,
            ],
            'students' => $students
        ];
    }

    /**
     * Guarda o actualiza las notas de forma masiva (upsert) y recalcula el boletín del periodo.
     */
    public function saveGradebook(Activity $activity, array $grades, ?int $gradedBy = null): void
    {
        $this->validateOwnership($activity);
        
        $gradedBy = $gradedBy ?? Auth::id();

        // Validaciones del periodo
        $period = $activity->period;
        if (!$period || !$period->is_active || $period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'activity_id' => 'No se pueden registrar notas en un período inactivo o cerrado.',
            ]);
        }

        // Sistema de calificación
        $assignment = $activity->assignment;
        $gradingSystem = $assignment->academicYear->gradingSystem;

        if (!$gradingSystem) {
            throw new \Exception("No hay un sistema de calificación configurado para este año académico.");
        }

        if ($assignment->academicYear->status !== AcademicYearStatus::ACTIVE->value) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Solo se pueden registrar notas en un año académico activo.',
            ]);
        }

        if (!$gradedBy) {
            throw new \Exception("No se ha podido identificar al usuario que califica. Asegúrese de estar autenticado.");
        }

        // Preparar data para upsert
        $courseSubjectId = $assignment->course_subject_id;
        $now = now();
        $upsertData = [];

        // Asegurarnos que no inserten notas para estudiantes de otra institución o sección
        $validEnrollmentIds = $assignment->getEnrollments()->pluck('id')->toArray();

        foreach ($grades as $grade) {
            if (!in_array($grade['enrollment_id'], $validEnrollmentIds)) {
                throw ValidationException::withMessages([
                    'grades' => "La matrícula {$grade['enrollment_id']} no es válida para esta asignación."
                ]);
            }

            // Validar que la nota esté dentro del rango
            $val = (float) $grade['value'];
            if ($val < $gradingSystem->min_value || $val > $gradingSystem->max_value) {
                throw ValidationException::withMessages([
                    'grades' => "La nota {$val} está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                ]);
            }

            $upsertData[] = [
                'institution_id'    => $activity->institution_id,
                'enrollment_id'     => $grade['enrollment_id'],
                'activity_id'       => $activity->id,
                'value'             => $val,
                'graded_by'         => $gradedBy,
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
        }

        if (!empty($upsertData)) {
            Grade::upsert(
                $upsertData,
                ['enrollment_id', 'activity_id'],
                ['value', 'graded_by', 'updated_at']
            );
        }

        // Recalcular resultados del periodo para esta asignación
        $this->periodResultService->calculateForAssignment($assignment->id, $period->id, true);
    }

    /**
     * Valida que el usuario autenticado (si es docente) sea dueño de la asignación.
     */
    private function validateOwnership(Activity $activity): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) return;

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isTeacher()) {
            $assignment = $activity->assignment;
            if ($assignment->teacher_id !== $user->teacher->id) {
                abort(403, 'No tienes permiso para acceder o calificar esta asignación.');
            }
        }
    }
}
