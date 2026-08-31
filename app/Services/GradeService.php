<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Grade;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeService
{
    /**
     * Guarda masivamente calificaciones validando la coherencia institucional, 
     * académica y de periodo, de manera atómica (fail-fast).
     */
    public function bulkStore(Activity $activity, array $grades, int $teacherUserId, int $institutionId): int
    {
        // 1. Autorización: la actividad debe pertenecer a una asignación de este profesor
        $assignment = $activity->assignment()->with('teacher')->firstOrFail();
        
        if ($assignment->teacher->user_id !== $teacherUserId) {
            throw ValidationException::withMessages([
                'assignment' => 'No tienes permiso para calificar en esta asignación.',
            ]);
        }

        if ($assignment->institution_id !== $institutionId) {
            throw ValidationException::withMessages(['institution' => 'Inconsistencia institucional.']);
        }
        
        if (!$assignment->is_active) {
            throw ValidationException::withMessages(['assignment' => 'La asignación académica no está activa.']);
        }

        // 2. Coherencia del Periodo
        $period = $activity->period()->with('periodClosing')->firstOrFail();
        
        if ($period->institution_id !== $institutionId || $period->academic_year_id !== $assignment->academic_year_id) {
             throw ValidationException::withMessages(['period' => 'Inconsistencia institucional o de año académico en el periodo.']);
        }
        
        if (!$period->is_active) {
            throw ValidationException::withMessages(['period' => 'El periodo académico está inactivo.']);
        }

        if ($period->periodClosing && $period->periodClosing->grades_closed) {
            throw ValidationException::withMessages(['period' => 'El registro de calificaciones para este periodo está cerrado.']);
        }

        // 3. Validación de Enrollments (Fail-fast atómico)
        $requestedEnrollmentIds = collect($grades)->pluck('enrollment_id')->unique()->toArray();
        
        $validEnrollments = Enrollment::whereIn('id', $requestedEnrollmentIds)
            ->where('institution_id', $institutionId)
            ->where('section_id', $assignment->section_id)
            ->where('academic_year_id', $assignment->academic_year_id)
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();
            
        $invalidIds = array_diff($requestedEnrollmentIds, $validEnrollments);
        
        if (!empty($invalidIds)) {
            throw ValidationException::withMessages([
                'enrollments' => 'Uno o más estudiantes son inválidos (fuera de sección, año, tenant o inactivos). IDs inválidos: ' . implode(', ', $invalidIds),
            ]);
        }
        
        // 4. Bulk Persist (Upsert)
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

        DB::transaction(function () use ($upsertData) {
            Grade::upsert(
                $upsertData,
                ['enrollment_id', 'activity_id'], 
                ['value', 'graded_by', 'updated_at'] 
            );
        });
        
        return count($upsertData);
    }
}
