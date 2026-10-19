<?php

namespace App\Services\Academic;

use App\Models\RotationGroup;
use App\Models\Period;
use App\Models\EnrollmentSubject;
use App\Models\CourseSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\PeriodResult;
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

            // 1. Validar que el período pertenece al mismo año académico de la sección del grupo
            if ((int)$period->academic_year_id !== (int)$group->section->academic_year_id) {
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

            // 4. Validar existencia de AcademicAssignment (docente asignado a la materia)
            // Prioridad 1: Buscar asignación específica para el grupo de rotación actual
            $assignment = \App\Models\AcademicAssignment::where('course_subject_id', $courseSubjectId)
                ->where('section_id', $group->section_id)
                ->where('academic_year_id', $group->section->academic_year_id)
                ->where('institution_id', $group->institution_id)
                ->where('rotation_group_id', $groupId)
                ->where('is_active', true)
                ->first();

            // Prioridad 2: Buscar asignación activa de la misma materia, sección y año (permitiendo cualquier rotation_group_id o NULL)
            if (!$assignment) {
                $assignment = \App\Models\AcademicAssignment::where('course_subject_id', $courseSubjectId)
                    ->where('section_id', $group->section_id)
                    ->where('academic_year_id', $group->section->academic_year_id)
                    ->where('institution_id', $group->institution_id)
                    ->where('is_active', true)
                    ->first();
            }

            if (!$assignment) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'No existe una asignación docente activa (AcademicAssignment) para esta materia en este grupo o sección. Por favor, asigna un docente en la configuración académica antes de ejecutar la rotación.'
                ]);
            }

            // 5. Obtener estudiantes que pertenecen al grupo de rotación
            $enrollmentIds = EnrollmentRotationGroup::where('rotation_group_id', $groupId)
                ->where('is_active', true)
                ->pluck('enrollment_id')
                ->unique();

            if ($enrollmentIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'rotation_group_id' => 'El grupo de rotación no tiene estudiantes inscritos actualmente.'
                ]);
            }

            // 6. Validar que no existan calificaciones registradas para las materias rotativas activas actuales
            $activeSubjectIds = EnrollmentSubject::whereIn('enrollment_id', $enrollmentIds)
                ->where('period_id', $periodId)
                ->where('type', 'ROTATION')
                ->where('course_subject_id', '!=', $courseSubjectId)
                ->where('is_active', true)
                ->pluck('course_subject_id')
                ->unique();

            if ($activeSubjectIds->isNotEmpty()) {
                // Validar si existe PeriodResult consolidado
                $hasPeriodResults = PeriodResult::whereIn('enrollment_id', $enrollmentIds)
                    ->where('period_id', $periodId)
                    ->whereIn('course_subject_id', $activeSubjectIds)
                    ->exists();

                if ($hasPeriodResults) {
                    throw ValidationException::withMessages([
                        'course_subject_id' => 'No se puede cambiar la rotación porque ya existen calificaciones registradas para la materia actual en este período. Anule las calificaciones antes de cambiar la rotación.'
                    ]);
                }

                // Validar si existen calificaciones parciales (Grade)
                $hasGrades = Grade::whereIn('enrollment_id', $enrollmentIds)
                    ->whereHas('activity', function ($query) use ($periodId, $activeSubjectIds, $group) {
                        $query->where('period_id', $periodId)
                            ->whereHas('assignment', function ($q) use ($activeSubjectIds, $group) {
                                $q->where('section_id', $group->section_id)
                                    ->whereIn('course_subject_id', $activeSubjectIds);
                            });
                    })
                    ->exists();

                if ($hasGrades) {
                    throw ValidationException::withMessages([
                        'course_subject_id' => 'No se puede cambiar la rotación porque ya existen calificaciones registradas para la materia actual en este período. Anule las calificaciones antes de cambiar la rotación.'
                    ]);
                }
            }

            // 7. Reconciliación de exclusividad en el período actual:
            // Desactivar cualquier otra materia rotativa que el estudiante tenga activa en este mismo período.
            EnrollmentSubject::whereIn('enrollment_id', $enrollmentIds)
                ->where('period_id', $periodId)
                ->where('type', 'ROTATION')
                ->where('course_subject_id', '!=', $courseSubjectId)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'status'    => 'DROPPED',
                ]);

            $createdCount = 0;

            foreach ($enrollmentIds as $enrollmentId) {
                // Idempotencia y asignación de la materia objetivo
                $existing = EnrollmentSubject::where('enrollment_id', $enrollmentId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->where('period_id', $periodId)
                    ->first();

                if ($existing) {
                    if (!$existing->is_active || $existing->status !== 'ENROLLED') {
                        $existing->update([
                            'is_active'   => true,
                            'status'      => 'ENROLLED',
                            'selected_at' => now(),
                        ]);
                        $createdCount++;
                    }
                } else {
                    EnrollmentSubject::create([
                        'enrollment_id'     => $enrollmentId,
                        'course_subject_id' => $courseSubjectId,
                        'period_id'         => $periodId,
                        'type'              => 'ROTATION',
                        'status'            => 'ENROLLED',
                        'selected_at'       => now(),
                        'is_active'         => true,
                    ]);
                    $createdCount++;
                }
            }

            // 8. Propagación física de vigencia hacia períodos posteriores del mismo año académico
            $groupSubjectIds = $group->rotationGroupSubjects()
                ->pluck('course_subject_id')
                ->unique();

            $subsequentPeriods = Period::where('academic_year_id', $period->academic_year_id)
                ->where('number', '>', $period->number)
                ->orderBy('number', 'asc')
                ->get();

            foreach ($subsequentPeriods as $nextPeriod) {
                // Condición de Parada 1: Si el período posterior está cerrado, detener propagación
                if ($nextPeriod->status === 'CLOSED' || $nextPeriod->periodClosing()->exists()) {
                    break;
                }

                // Condición de Parada 2: Si contiene calificaciones ya asentadas en otra materia rotativa del grupo:
                // a) PeriodResult en otra materia rotativa
                $hasConflictingPeriodResults = PeriodResult::whereIn('enrollment_id', $enrollmentIds)
                    ->where('period_id', $nextPeriod->id)
                    ->where('course_subject_id', '!=', $courseSubjectId)
                    ->whereIn('course_subject_id', $groupSubjectIds)
                    ->exists();

                if ($hasConflictingPeriodResults) {
                    break;
                }

                // b) Calificaciones parciales (Grade) en otra materia rotativa
                $hasConflictingGrades = Grade::whereIn('enrollment_id', $enrollmentIds)
                    ->whereHas('activity', function ($query) use ($nextPeriod, $courseSubjectId, $group, $groupSubjectIds) {
                        $query->where('period_id', $nextPeriod->id)
                            ->whereHas('assignment', function ($q) use ($courseSubjectId, $group, $groupSubjectIds) {
                                $q->where('section_id', $group->section_id)
                                    ->where('course_subject_id', '!=', $courseSubjectId)
                                    ->whereIn('course_subject_id', $groupSubjectIds);
                            });
                    })
                    ->exists();

                if ($hasConflictingGrades) {
                    break;
                }

                // Condición de Parada 3: Si contiene asistencias en otra materia rotativa
                $hasConflictingAttendance = \App\Models\Attendance::whereIn('enrollment_id', $enrollmentIds)
                    ->where('period_id', $nextPeriod->id)
                    ->whereHas('assignment', function ($q) use ($courseSubjectId, $group, $groupSubjectIds) {
                        $q->where('section_id', $group->section_id)
                            ->where('course_subject_id', '!=', $courseSubjectId)
                            ->whereIn('course_subject_id', $groupSubjectIds);
                    })
                    ->exists();

                if ($hasConflictingAttendance) {
                    break;
                }

                // Condición de Parada 4: Si contiene observaciones en otra materia rotativa
                $hasConflictingObservations = \App\Models\ReportObservation::whereIn('enrollment_id', $enrollmentIds)
                    ->where('period_id', $nextPeriod->id)
                    ->where('course_subject_id', '!=', $courseSubjectId)
                    ->whereIn('course_subject_id', $groupSubjectIds)
                    ->exists();

                if ($hasConflictingObservations) {
                    break;
                }

                // Período posterior libre de conflictos: aplicar la misma materia rotativa respetando H6-H
                EnrollmentSubject::whereIn('enrollment_id', $enrollmentIds)
                    ->where('period_id', $nextPeriod->id)
                    ->where('type', 'ROTATION')
                    ->where('course_subject_id', '!=', $courseSubjectId)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'status'    => 'DROPPED',
                    ]);

                foreach ($enrollmentIds as $enrollmentId) {
                    $existingNext = EnrollmentSubject::where('enrollment_id', $enrollmentId)
                        ->where('course_subject_id', $courseSubjectId)
                        ->where('period_id', $nextPeriod->id)
                        ->first();

                    if ($existingNext) {
                        if (!$existingNext->is_active || $existingNext->status !== 'ENROLLED') {
                            $existingNext->update([
                                'is_active'   => true,
                                'status'      => 'ENROLLED',
                                'selected_at' => now(),
                            ]);
                        }
                    } else {
                        EnrollmentSubject::create([
                            'enrollment_id'     => $enrollmentId,
                            'course_subject_id' => $courseSubjectId,
                            'period_id'         => $nextPeriod->id,
                            'type'              => 'ROTATION',
                            'status'            => 'ENROLLED',
                            'selected_at'       => now(),
                            'is_active'         => true,
                        ]);
                    }
                }
            }

            return [
                'success' => true,
                'message' => "Rotación aplicada exitosamente. Se crearon $createdCount asignaciones históricas.",
                'assigned_count' => $createdCount
            ];
        });
    }

    /**
     * Sincroniza y reconcilia las materias de rotación (EnrollmentSubject) para los estudiantes
     * de un grupo de rotación, garantizando que los estudiantes de ingreso tardío reciban
     * las asignaciones correspondientes en los períodos académicamente elegibles.
     *
     * @param RotationGroup $rotationGroup
     * @param array $enrollmentIds
     * @return array
     */
    public function syncGroupEnrollmentSubjects(RotationGroup $rotationGroup, array $enrollmentIds): array
    {
        if (empty($enrollmentIds)) {
            return ['synced_count' => 0];
        }

        $section = $rotationGroup->section;
        if (!$section || !$section->academic_year_id) {
            return ['synced_count' => 0];
        }

        // Materias configuradas y activas para este grupo de rotación
        $configuredSubjectIds = $rotationGroup->rotationGroupSubjects()
            ->where('is_active', true)
            ->pluck('course_subject_id')
            ->unique();

        if ($configuredSubjectIds->isEmpty()) {
            return ['synced_count' => 0];
        }

        // Obtener todos los períodos del año académico ordenados por número
        $periods = Period::where('academic_year_id', $section->academic_year_id)
            ->orderBy('number', 'asc')
            ->get();

        if ($periods->isEmpty()) {
            return ['synced_count' => 0];
        }

        // Obtener las matrículas válidas, activas y pertenecientes a la institución, sección y año del grupo
        $enrollments = Enrollment::where('institution_id', $rotationGroup->institution_id)
            ->where('section_id', $rotationGroup->section_id)
            ->where('academic_year_id', $section->academic_year_id)
            ->where('is_active', true)
            ->where('status', 'ACTIVE')
            ->whereIn('id', $enrollmentIds)
            ->get();

        if ($enrollments->isEmpty()) {
            return ['synced_count' => 0];
        }

        $syncedCount = 0;

        // Estudiantes actualmente asociados a este grupo en la tabla pivot
        $groupStudentIds = EnrollmentRotationGroup::where('rotation_group_id', $rotationGroup->id)
            ->where('is_active', true)
            ->pluck('enrollment_id')
            ->unique();

        foreach ($periods as $period) {
            // 1. Respetar períodos cerrados o con cierre asentado
            if ($period->status === 'CLOSED' || $period->periodClosing()->exists()) {
                continue;
            }

            // 2. Determinar la materia de rotación activa de este grupo en este período.
            // Se busca entre los estudiantes del grupo que ya tengan EnrollmentSubject en este período.
            $existingActiveES = EnrollmentSubject::whereIn('enrollment_id', $groupStudentIds)
                ->where('period_id', $period->id)
                ->where('type', 'ROTATION')
                ->where('status', 'ENROLLED')
                ->where('is_active', true)
                ->whereIn('course_subject_id', $configuredSubjectIds)
                ->get();

            $uniqueCsIds = $existingActiveES->pluck('course_subject_id')->unique();

            // Solo se reconcilia si hay una única materia activa y configurada para el grupo en este período
            if ($uniqueCsIds->count() !== 1) {
                continue;
            }

            $courseSubjectId = $uniqueCsIds->first();

            // 3. Reconciliar para cada matrícula en el grupo
            foreach ($enrollments as $enrollment) {
                // a) Validar elegibilidad académica por fecha de matrícula
                if (!$enrollment->wasEnrolledInPeriod($period)) {
                    continue;
                }

                // b) Proteger calificaciones y resultados existentes en otra materia para este período
                $hasConflictingGrades = Grade::where('enrollment_id', $enrollment->id)
                    ->whereHas('activity', function ($query) use ($period, $courseSubjectId) {
                        $query->where('period_id', $period->id)
                            ->whereHas('assignment', function ($q) use ($courseSubjectId) {
                                $q->where('course_subject_id', '!=', $courseSubjectId);
                            });
                    })
                    ->exists();

                if ($hasConflictingGrades) {
                    continue;
                }

                $hasConflictingPeriodResults = PeriodResult::where('enrollment_id', $enrollment->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', '!=', $courseSubjectId)
                    ->exists();

                if ($hasConflictingPeriodResults) {
                    continue;
                }

                // c) Idempotencia y asignación con la clave única (enrollment_id, course_subject_id, period_id)
                $existing = EnrollmentSubject::where('enrollment_id', $enrollment->id)
                    ->where('course_subject_id', $courseSubjectId)
                    ->where('period_id', $period->id)
                    ->first();

                if ($existing) {
                    if (!$existing->is_active || $existing->status !== 'ENROLLED' || $existing->type !== 'ROTATION') {
                        $existing->update([
                            'type'        => 'ROTATION',
                            'is_active'   => true,
                            'status'      => 'ENROLLED',
                            'selected_at' => $existing->selected_at ?? now(),
                        ]);
                        $syncedCount++;
                    }
                } else {
                    EnrollmentSubject::create([
                        'enrollment_id'     => $enrollment->id,
                        'course_subject_id' => $courseSubjectId,
                        'period_id'         => $period->id,
                        'type'              => 'ROTATION',
                        'status'            => 'ENROLLED',
                        'selected_at'       => now(),
                        'is_active'         => true,
                    ]);
                    $syncedCount++;
                }
            }
        }

        return ['synced_count' => $syncedCount];
    }
}
