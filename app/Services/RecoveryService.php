<?php

namespace App\Services;

use App\Models\Recovery;
use App\Models\PeriodResult;
use App\Models\GradingScale;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\AcademicAssignment;
use Illuminate\Support\Facades\DB;
use Exception;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RecoveryService
{
    /**
     * Registra o actualiza una nivelación para un estudiante.
     */
    public function saveRecovery(array $data): Recovery
    {
        return DB::transaction(function () use ($data) {
            $enrollment = Enrollment::with('section.academicYear.gradingSystem')->findOrFail($data['enrollment_id']);
            $period = Period::findOrFail($data['period_id']);
            $courseSubjectId = $data['course_subject_id'];
            $gradingSystem = $enrollment->section->academicYear->gradingSystem;

            if (!$gradingSystem) {
                throw new Exception('No hay un sistema de calificación configurado.');
            }

            // 1. Validar que el periodo esté CERRADO
            if ($period->status !== 'CLOSED') {
                throw new Exception('No se puede registrar una recuperación para un periodo que no está cerrado.');
            }

            // 2. Validar que el docente esté asignado a la materia
            $isAssigned = AcademicAssignment::where('teacher_id', $data['teacher_id'])
                ->where('course_subject_id', $courseSubjectId)
                ->where('section_id', $enrollment->section_id)
                ->active()
                ->exists();

            if (!$isAssigned) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'El docente no está asignado a esta materia en este grupo.'
                ]);
            }

            // 3. Obtener el resultado de periodo actual
            $periodResult = PeriodResult::where('enrollment_id', $enrollment->id)
                ->where('period_id', $period->id)
                ->where('course_subject_id', $courseSubjectId)
                ->first();

            if (!$periodResult) {
                throw new Exception('No se encontró un resultado de periodo previo para esta materia.');
            }

            // 4. Validar que la materia esté PERDIDA
            $previousScore = (float) $periodResult->subject_average;
            $passingScore = (float) $gradingSystem->passing_score;

            if ($previousScore >= $passingScore) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'La materia ya está aprobada, no requiere recuperación.'
                ]);
            }

            $recoveryScore = $data['recovery_score'];

            // 5. Lógica de puntaje final (La nota de recuperación reemplaza)
            $finalScore = $recoveryScore;

            // 6. Crear registro de recuperación
            $recovery = Recovery::updateOrCreate(
                [
                    'enrollment_id'     => $enrollment->id,
                    'course_subject_id' => $courseSubjectId,
                    'period_id'         => $period->id,
                    'attempt_number'    => $data['attempt_number'] ?? 1,
                ],
                [
                    'teacher_id'      => $data['teacher_id'],
                    'previous_score'  => $previousScore,
                    'recovery_score'  => $recoveryScore,
                    'final_score'     => $finalScore,
                    'recovery_date'   => $data['recovery_date'] ?? now(),
                    'activities_done' => $data['activities_done'] ?? null,
                    'achievements'    => $data['achievements'] ?? null,
                    'observations'    => $data['observations'] ?? null,
                    'status'          => $finalScore >= $passingScore ? 'APPROVED' : 'FAILED',
                    'created_by'      => Auth::id() ?? 1,
                ]
            );

            // 7. Sincronizar con PeriodResult
            $this->syncWithPeriodResult($periodResult, $finalScore, $gradingSystem);

            return $recovery;
        });
    }

    /**
     * Actualiza una recuperación existente.
     */
    public function updateRecovery(Recovery $recovery, array $data): Recovery
    {
        return DB::transaction(function () use ($recovery, $data) {
            $enrollment = $recovery->enrollment()->with('section.academicYear.gradingSystem')->first();
            $gradingSystem = $enrollment->section->academicYear->gradingSystem;

            $recoveryScore = $data['recovery_score'];
            $finalScore = $recoveryScore; // Reemplazo

            $recovery->update([
                'recovery_score'  => $recoveryScore,
                'final_score'     => $finalScore,
                'recovery_date'   => $data['recovery_date'] ?? $recovery->recovery_date,
                'activities_done' => $data['activities_done'] ?? $recovery->activities_done,
                'achievements'    => $data['achievements'] ?? $recovery->achievements,
                'observations'    => $data['observations'] ?? $recovery->observations,
                'status'          => $finalScore >= $gradingSystem->passing_score ? 'APPROVED' : 'FAILED',
            ]);

            // Sincronizar con PeriodResult
            $periodResult = PeriodResult::where('enrollment_id', $recovery->enrollment_id)
                ->where('period_id', $recovery->period_id)
                ->where('course_subject_id', $recovery->course_subject_id)
                ->first();

            if ($periodResult) {
                $this->syncWithPeriodResult($periodResult, $finalScore, $gradingSystem);
            }

            return $recovery;
        });
    }

    /**
     * Sincroniza el resultado de la nivelación con la tabla de resultados de periodo.
     */
    private function syncWithPeriodResult(PeriodResult $periodResult, float $finalScore, $gradingSystem): void
    {
        // Buscar la nueva escala de calificación
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $finalScore)
            ->where('max_score', '>=', $finalScore)
            ->first();

        $periodResult->update([
            'subject_average'  => round($finalScore, $gradingSystem->decimal_places ?? 2),
            'grading_scale_id' => $scale?->id,
            'approval_status'  => $finalScore >= $gradingSystem->passing_score ? 'APPROVED' : 'FAILED',
        ]);
    }

    /**
     * Obtiene las nivelaciones de una sección y periodo.
     */
    public function getRecoveriesBySection(int $sectionId, int $periodId)
    {
        return Recovery::with(['enrollment.student.user', 'courseSubject.subject', 'teacher.user'])
            ->whereHas('enrollment', function ($q) use ($sectionId) {
                $q->where('section_id', $sectionId);
            })
            ->where('period_id', $periodId)
            ->get();
    }
}
