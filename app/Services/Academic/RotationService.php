<?php

namespace App\Services\Academic;

use App\Models\RotationGroup;
use App\Models\Period;
use App\Models\EnrollmentSubject;
use App\Models\CourseSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RotationService
{
    /**
     * Configura y aplica una rotación a un grupo, asignando a los estudiantes una nueva materia para un período específico.
     *
     * @param int $groupId
     * @param int $periodId
     * @param int $courseSubjectId
     * @return array
     */
    public function applyRotation(int $groupId, int $periodId, int $courseSubjectId): array
    {
        return DB::transaction(function () use ($groupId, $periodId, $courseSubjectId) {
            $group = RotationGroup::with('section')->findOrFail($groupId);
            $period = Period::findOrFail($periodId);
            $courseSubject = CourseSubject::findOrFail($courseSubjectId);

            // 1. Validar que el período pertenece al mismo año académico del grupo
            if ((int)$period->academic_year_id !== (int)$group->academic_year_id) {
                throw ValidationException::withMessages([
                    'period_id' => 'El período no pertenece al mismo año académico del grupo de rotación.'
                ]);
            }

            // 2. Validar que el período no esté cerrado
            if ($period->status === 'CLOSED') {
                throw ValidationException::withMessages([
                    'period_id' => 'No se pueden aplicar rotaciones en un período cerrado.'
                ]);
            }

            // 3. Validar que la materia pertenezca a la configuración del grupo
            $subjectBelongs = $group->rotationGroupSubjects()
                ->where('course_subject_id', $courseSubjectId)
                ->exists();

            if (!$subjectBelongs) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'La materia seleccionada no está configurada para este grupo de rotación.'
                ]);
            }

            // 4. Obtener estudiantes que actualmente están en el grupo de rotación
            // Buscamos a través de enrollment_subjects
            $enrollmentIds = EnrollmentSubject::where('rotation_group_id', $groupId)
                ->where('is_active', true)
                ->pluck('enrollment_id')
                ->unique();

            if ($enrollmentIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'rotation_group_id' => 'El grupo de rotación no tiene estudiantes inscritos actualmente.'
                ]);
            }

            $createdCount = 0;

            foreach ($enrollmentIds as $enrollmentId) {
                // 5. Validar idempotencia (No duplicar asignaciones si ya existe)
                $exists = EnrollmentSubject::where('enrollment_id', $enrollmentId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->where('period_id', $periodId)
                    ->exists();

                if (!$exists) {
                    EnrollmentSubject::create([
                        'enrollment_id'     => $enrollmentId,
                        'course_subject_id' => $courseSubjectId,
                        'rotation_group_id' => $groupId,
                        'period_id'         => $periodId,
                        'type'              => 'ROTATION',
                        'status'            => 'ENROLLED',
                        'selected_at'       => now(),
                        'is_active'         => true,
                    ]);
                    $createdCount++;
                }
            }

            return [
                'success' => true,
                'message' => "Rotación aplicada exitosamente. Se crearon $createdCount asignaciones históricas.",
                'assigned_count' => $createdCount
            ];
        });
    }
}
