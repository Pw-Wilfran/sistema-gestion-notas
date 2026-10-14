<?php

namespace App\Services;

use App\Models\ReportObservation;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ReportObservationService
{
    /**
     * Crear una nueva observación.
     */
    public function create(array $data): ReportObservation
    {
        $this->validateBusinessRules($data);

        // Guardado idempotente para observaciones generales (course_subject_id === null)
        if (empty($data['course_subject_id'])) {
            $existing = ReportObservation::where('enrollment_id', $data['enrollment_id'])
                ->where('period_id', $data['period_id'])
                ->whereNull('course_subject_id')
                ->first();

            if ($existing) {
                $existing->update([
                    'observation' => $data['observation'],
                    'type'        => $data['type'] ?? $existing->type,
                    'teacher_id'  => $data['teacher_id'] ?? $existing->teacher_id,
                ]);

                return $existing->fresh();
            }
        }

        return ReportObservation::create($data);
    }

    /**
     * Actualizar una observación existente.
     */
    public function update(ReportObservation $observation, array $data): ReportObservation
    {
        // No permitir modificar campos inmutables
        if (array_key_exists('course_subject_id', $data)) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'No se permite modificar la materia de la observación.'
            ]);
        }

        unset($data['teacher_id'], $data['enrollment_id'], $data['period_id'], $data['course_subject_id']);

        // Impedir mutación de tipo incompatible con la naturaleza de la observación
        if (isset($data['type'])) {
            if ($observation->course_subject_id !== null && $data['type'] === 'GENERAL') {
                throw ValidationException::withMessages([
                    'type' => 'Una observación de asignatura no puede convertirse en observación general.'
                ]);
            }

            if ($observation->course_subject_id === null && $data['type'] === 'ACADEMIC') {
                throw ValidationException::withMessages([
                    'type' => 'Una observación general no puede convertirse en observación de asignatura.'
                ]);
            }
        }

        // Combinamos datos actuales con nuevos para validar reglas de negocio
        $combinedData = array_merge($observation->toArray(), $data);
        $this->validateBusinessRules($combinedData);

        $observation->update($data);
        return $observation->fresh();
    }

    /**
     * Eliminar una observación.
     */
    public function delete(ReportObservation $observation): void
    {
        $this->validatePeriodOpen($observation->period_id);
        $observation->delete();
    }

    /**
     * Validar reglas de negocio específicas.
     */
    private function validateBusinessRules(array $data): void
    {
        // 1. El estudiante debe estar matriculado (ya validado por exists en Request)
        $enrollment = Enrollment::with('section')->findOrFail($data['enrollment_id']);

        // 2. El docente debe pertenecer a la misma institución
        $teacher = \App\Models\Teacher::findOrFail($data['teacher_id']);
        if ($teacher->institution_id !== $enrollment->institution_id) {
            throw ValidationException::withMessages([
                'teacher_id' => 'El docente no pertenece a la misma institución de la matrícula.'
            ]);
        }

        // 3. El período debe pertenecer al año académico de la matrícula
        $period = Period::findOrFail($data['period_id']);
        if ($period->academic_year_id !== $enrollment->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo seleccionado no pertenece al año académico de la matrícula.'
            ]);
        }
        
        $this->validatePeriodOpen($period->id);

        // 4. Si es observación académica, exigir course_subject_id
        if ($data['type'] === 'ACADEMIC' && empty($data['course_subject_id'])) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'Las observaciones académicas requieren especificar una materia.'
            ]);
        }

        // 5. Si se proporciona course_subject_id, validar tenant y pertenencia al grado o curso del estudiante
        if (!empty($data['course_subject_id'])) {
            $courseSubject = \App\Models\CourseSubject::withoutGlobalScopes()->find($data['course_subject_id']);

            if (!$courseSubject || (int) $courseSubject->institution_id !== (int) $enrollment->institution_id) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'La materia no pertenece a la institución de la matrícula.'
                ]);
            }

            if (!$enrollment->section || (int) $courseSubject->course_id !== (int) $enrollment->section->course_id) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'La materia no pertenece al grado o curso de la matrícula del estudiante.'
                ]);
            }
        }

        // 6. Si es observación general (sin materia), solo el director de grupo de la sección o un administrador puede registrarla o modificarla
        if (empty($data['course_subject_id'])) {
            /** @var User|null $user */
            $user = Auth::user();
            $isAdmin = $user && $user->isAdmin();

            if (!$isAdmin) {
                $teacherId = ($user && $user->isTeacher() && $user->teacher) ? (int) $user->teacher->id : (int) $data['teacher_id'];
                $isDirector = $enrollment->section && (int) $enrollment->section->director_teacher_id === $teacherId;
                if (!$isDirector) {
                    throw new AuthorizationException('Solo el director de grupo de la sección o un administrador puede registrar o modificar observaciones generales.');
                }
            }
        }

        // 7. Si es observación general, validar límite máximo de 350 caracteres
        if (empty($data['course_subject_id']) && isset($data['observation']) && mb_strlen($data['observation']) > 350) {
            throw ValidationException::withMessages([
                'observation' => 'La observación general no puede exceder los 350 caracteres.'
            ]);
        }
    }

    private function validatePeriodOpen(int $periodId): void
    {
        $period = Period::with('periodClosing')->findOrFail($periodId);
        
        // El registro de observaciones se considera cerrado si existe un cierre de periodo.
        // NO dependemos del campo de texto 'observations', sino de la existencia del cierre.
        if ($period->periodClosing !== null) {
            throw ValidationException::withMessages([
                'period' => 'El periodo está cerrado. No se pueden registrar o modificar observaciones.'
            ]);
        }
    }
}
