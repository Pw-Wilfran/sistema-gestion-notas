<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\Activity;
use App\Models\Grade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeService
{
    /**
     * Guarda o actualiza notas de forma masiva para una actividad.
     */
    public function store(Activity $activity, array $gradesData, ?int $gradedBy = null): void
    {
        $gradedBy = $gradedBy ?? Auth::id();

        // Validar que la actividad pertenece a un período abierto
        $period = $activity->period;
        if (!$period || !$period->is_active) {
            throw ValidationException::withMessages([
                'activity' => 'No se pueden registrar notas en un período cerrado o inactivo.',
            ]);
        }

        // Obtener el sistema de calificación del año académico de la asignación
        $assignment = $activity->assignment;
        $gradingSystem = $assignment->academicYear->gradingSystem;

        if (!$gradingSystem) {
            throw new \Exception("No hay un sistema de calificación configurado para este año académico.");
        }

        // Validar que el año académico esté activo
        if ($assignment->academicYear->status !== AcademicYearStatus::ACTIVE->value) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Solo se pueden registrar notas en un año académico activo.',
            ]);
        }

        if (!$gradedBy) {
            throw new \Exception("No se ha podido identificar al usuario que califica. Asegúrese de estar autenticado.");
        }

        DB::transaction(function () use ($activity, $gradesData, $gradedBy, $assignment, $gradingSystem) {
            foreach ($gradesData as $data) {
                // Validar que la nota esté dentro del rango permitido por el sistema
                if ($data['value'] < $gradingSystem->min_value || $data['value'] > $gradingSystem->max_value) {
                    throw new \Exception("La nota {$data['value']} está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value}) por el sistema {$gradingSystem->name}.");
                }

                Grade::updateOrCreate(
                    [
                        'enrollment_id' => $data['enrollment_id'],
                        'activity_id'   => $activity->id,
                    ],
                    [
                        'course_subject_id' => $assignment->course_subject_id,
                        'value'             => $data['value'],
                        'graded_by'         => $gradedBy,
                    ]
                );
            }
        });
    }

    /**
     * Obtiene las notas de una actividad con información del estudiante.
     */
    public function getGradesByActivity(Activity $activity)
    {
        return Grade::with(['enrollment.student.user'])
            ->where('activity_id', $activity->id)
            ->get();
    }
}
