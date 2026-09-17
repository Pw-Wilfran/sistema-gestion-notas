<?php

namespace App\Services;

use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\Enrollment;
use App\Models\AcademicAssignment;
use App\Models\Recovery;
use Illuminate\Validation\ValidationException;

class RecoveryBusinessRules
{
    /**
     * Valida que una recuperación se pueda registrar o actualizar.
     */
    public function validateEligibility(
        int $enrollmentId,
        int $assignmentId,
        int $periodId,
        int $teacherId,
        ?float $recoveryScore = null
    ): array {
        // 1. Validar que la asignación existe y pertenece al docente autenticado
        $assignment = AcademicAssignment::with(['courseSubject', 'academicYear.gradingSystem', 'section.academicYear.gradingSystem'])->find($assignmentId);
        
        if (!$assignment) {
            throw ValidationException::withMessages(['assignment_id' => 'La asignación académica no existe.']);
        }

        if ($assignment->teacher_id !== $teacherId) {
            throw ValidationException::withMessages(['teacher_id' => 'El docente no está asignado a este curso.']);
        }

        if (!$assignment->is_active) {
            throw ValidationException::withMessages(['assignment_id' => 'La asignación académica no está activa.']);
        }

        $academicYear = $assignment->academicYear ?? $assignment->section?->academicYear;
        if ($academicYear && ($academicYear->status === 'CLOSED' || $academicYear->status === \App\Enums\AcademicYearStatus::CLOSED->value)) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se pueden gestionar recuperaciones en un año académico cerrado.'
            ]);
        }

        $gradingSystem = $academicYear?->gradingSystem;
        if (!$gradingSystem) {
            throw ValidationException::withMessages(['assignment_id' => 'No hay un sistema de calificación configurado.']);
        }

        // 2. Validar que la matrícula esté activa y en la asignación correcta
        $enrollment = Enrollment::find($enrollmentId);
        if ($enrollment && (int) $enrollment->institution_id !== (int) $assignment->institution_id) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'El estudiante no pertenece a la misma institución de la asignación.'
            ]);
        }

        $validEnrollments = $assignment->getEnrollments($periodId)->pluck('id')->toArray();
        
        if (!$enrollment || $enrollment->status !== 'ACTIVE' || !in_array($enrollmentId, $validEnrollments)) {
            throw ValidationException::withMessages(['enrollment_id' => 'El estudiante no tiene una matrícula activa en esta materia.']);
        }

        // 2.1 Validar coherencia del periodo con la asignación y el año académico
        $period = \App\Models\Period::withoutGlobalScopes()->find($periodId);
        if (!$period || (int) $period->academic_year_id !== (int) $assignment->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo no pertenece al año académico de la asignación.'
            ]);
        }

        if ((int) $period->institution_id !== (int) $assignment->institution_id) {
            throw ValidationException::withMessages([
                'period_id' => 'Inconsistencia institucional en el periodo.'
            ]);
        }

        // 3. Validar cierre del periodo y habilitación de recuperaciones
        $periodClosing = PeriodClosing::where('period_id', $periodId)->first();
        
        if (!$periodClosing || !$periodClosing->grades_closed) {
            throw ValidationException::withMessages(['period_id' => 'El periodo académico debe tener las notas cerradas antes de procesar recuperaciones.']);
        }

        if (!$periodClosing->recoveries_enabled) {
            throw ValidationException::withMessages(['period_id' => 'El registro de recuperaciones no está habilitado para este periodo.']);
        }

        // 4. Obtener el resultado final o de periodo previo (suponiendo que es PeriodResult)
        $periodResult = PeriodResult::where('enrollment_id', $enrollmentId)
            ->where('period_id', $periodId)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->first();

        if (!$periodResult) {
            throw ValidationException::withMessages(['period_id' => 'No se encontró un resultado de periodo para esta materia.']);
        }

        // 5. Validar que la materia esté reprobada
        $previousScore = (float) $periodResult->subject_average;
        $passingScore = (float) $gradingSystem->passing_score;

        if ($previousScore >= $passingScore) {
            throw ValidationException::withMessages(['enrollment_id' => 'La materia ya está aprobada, no requiere recuperación.']);
        }

        // 6. Validar rango E-02 de la nota de recuperación si se proporciona
        if ($recoveryScore !== null) {
            if ($recoveryScore < $gradingSystem->min_value || $recoveryScore > $gradingSystem->max_value) {
                throw ValidationException::withMessages([
                    'recovery_score' => "La nota de recuperación ({$recoveryScore}) está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                ]);
            }
        }

        // 7. Retornar información útil para el servicio
        return [
            'assignment' => $assignment,
            'enrollment' => $enrollment,
            'grading_system' => $gradingSystem,
            'period_result' => $periodResult,
            'previous_score' => $previousScore,
            'passing_score' => $passingScore,
        ];
    }

    /**
     * Valida que no exista una recuperación previa activa para evitar duplicados.
     */
    public function validateNoDuplicate(int $enrollmentId, int $assignmentId, int $periodId, ?int $ignoreRecoveryId = null): void
    {
        $query = Recovery::where('enrollment_id', $enrollmentId)
            ->where('assignment_id', $assignmentId)
            ->where('period_id', $periodId)
            ->where('status', '!=', 'CANCELLED');

        if ($ignoreRecoveryId) {
            $query->where('id', '!=', $ignoreRecoveryId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'Ya existe una recuperación registrada para este estudiante, materia y periodo.'
            ]);
        }
    }
}
