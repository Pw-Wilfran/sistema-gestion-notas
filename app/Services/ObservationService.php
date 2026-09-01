<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\ReportObservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ObservationService
{
    /**
     * Guarda masivamente observaciones validando la coherencia institucional, 
     * académica y de periodo, de manera atómica (fail-fast).
     */
    public function bulkStore(AcademicAssignment $assignment, int $periodId, array $observations, int $teacherUserId, int $institutionId): int
    {
        // 1. Autorización
        $assignment->load('teacher');
        $user = \App\Models\User::find($teacherUserId);
        
        if (!$user?->isAdmin() && $assignment->teacher->user_id !== $teacherUserId) {
            throw ValidationException::withMessages([
                'assignment' => 'No tienes permiso para registrar observaciones en esta asignación.',
            ]);
        }

        if ($assignment->institution_id !== $institutionId) {
            throw ValidationException::withMessages(['institution' => 'Inconsistencia institucional en la asignación.']);
        }
        
        if (!$assignment->is_active) {
            throw ValidationException::withMessages(['assignment' => 'La asignación académica no está activa.']);
        }

        // 2. Coherencia del Periodo
        $period = Period::with('periodClosing')->findOrFail($periodId);
        
        if ($period->institution_id !== $institutionId || $period->academic_year_id !== $assignment->academic_year_id) {
             throw ValidationException::withMessages(['period' => 'Inconsistencia institucional o de año académico en el periodo.']);
        }
        
        if (!$period->is_active) {
            throw ValidationException::withMessages(['period' => 'El periodo académico está inactivo.']);
        }

        // El registro de observaciones se considera cerrado si existe un cierre de periodo.
        // NO dependemos del campo de texto 'observations', sino de la existencia del cierre.
        if ($period->periodClosing !== null) {
            throw ValidationException::withMessages([
                'period' => 'El registro de observaciones para este periodo está cerrado.'
            ]);
        }

        // 3. Validación de Enrollments (Fail-fast atómico)
        $requestedEnrollmentIds = collect($observations)->pluck('enrollment_id')->unique()->toArray();
        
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
        $teacherId = $assignment->teacher_id;
        $courseSubjectId = $assignment->course_subject_id;
        
        foreach ($observations as $obsData) {
            $upsertData[] = [
                'enrollment_id'     => $obsData['enrollment_id'],
                'period_id'         => $periodId,
                'teacher_id'        => $teacherId,
                'course_subject_id' => $courseSubjectId,
                'type'              => $obsData['type'] ?? 'GENERAL', // O lo que requiera el sistema
                'observation'       => $obsData['observation'],
                // NOTA: ReportObservation no tiene timestamps standard (sólo created_at si lo tiene), 
                // según lo que vimos en el modelo (public $timestamps = false; // Solo tiene created_at)
                // Pero validaremos de todas formas la fecha si la migración lo requiere
            ];
        }

        DB::transaction(function () use ($upsertData) {
            foreach ($upsertData as $data) {
                ReportObservation::updateOrCreate(
                    [
                        'enrollment_id' => $data['enrollment_id'],
                        'period_id' => $data['period_id'],
                        'course_subject_id' => $data['course_subject_id'],
                    ],
                    [
                        'type' => $data['type'],
                        'observation' => $data['observation'],
                        'teacher_id' => $data['teacher_id'],
                    ]
                );
            }
        });
        
        return count($upsertData);
    }
}
