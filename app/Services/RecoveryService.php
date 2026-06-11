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
    // Modelos de cálculo de nota final
    const CALCULATION_REPLACE = 'REPLACE';      // Nota de recuperación reemplaza la original
    const CALCULATION_MINIMUM = 'MINIMUM';      // Si aprueba, usa la nota mínima aprobatoria
    const CALCULATION_AVERAGE = 'AVERAGE';      // Promedio entre nota original y recuperación

    /**
     * Registra o actualiza una recuperación para un estudiante.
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
                throw ValidationException::withMessages([
                    'period_id' => 'No se puede registrar una recuperación para un periodo que no está cerrado.'
                ]);
            }

            // 2. Obtener el resultado de periodo actual
            $periodResult = PeriodResult::where('enrollment_id', $enrollment->id)
                ->where('period_id', $period->id)
                ->where('course_subject_id', $courseSubjectId)
                ->first();

            if (!$periodResult) {
                throw ValidationException::withMessages([
                    'period_id' => 'No se encontró un resultado de periodo previo para esta materia. Primero calcula los resultados del periodo.'
                ]);
            }

            // 3. Validar que la materia esté PERDIDA
            $previousScore = (float) $periodResult->subject_average;
            $passingScore = (float) $gradingSystem->passing_score;

            if ($previousScore >= $passingScore) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'La materia ya está aprobada, no requiere recuperación.'
                ]);
            }

            // 4. Validar que NO exista una recuperación anterior (solo una por materia y periodo)
            $existingRecovery = Recovery::where('enrollment_id', $enrollment->id)
                ->where('course_subject_id', $courseSubjectId)
                ->where('period_id', $period->id)
                ->where('status', '!=', 'CANCELLED')
                ->first();

            if ($existingRecovery) {
                throw ValidationException::withMessages([
                    'enrollment_id' => 'Ya existe una recuperación para este estudiante en esta materia y periodo.'
                ]);
            }

            // 5. Validar que el docente esté asignado a la materia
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

            // 6. Calcular la nota final usando el modelo definido (Modelo 2 por defecto: MINIMUM)
            $recoveryScore = $data['recovery_score'];
            $calculationModel = self::CALCULATION_MINIMUM;
            $finalScore = $this->calculateFinalScore($previousScore, $recoveryScore, $passingScore, $calculationModel);

            // 7. Determinar el estado
            $status = $finalScore >= $passingScore ? 'APPROVED' : 'FAILED';

            // 8. Crear registro de recuperación
            $recovery = Recovery::create([
                'enrollment_id'     => $enrollment->id,
                'course_subject_id' => $courseSubjectId,
                'period_id'         => $period->id,
                'teacher_id'        => $data['teacher_id'],
                'previous_score'    => $previousScore,
                'recovery_score'    => $recoveryScore,
                'final_score'       => $finalScore,
                'recovery_date'     => $data['recovery_date'] ?? now(),
                'activities_done'   => $data['activities_done'] ?? null,
                'achievements'      => $data['achievements'] ?? null,
                'observations'      => $data['observations'] ?? null,
                'status'            => $status,
                'attempt_number'    => $data['attempt_number'] ?? 1,
                'created_by'        => Auth::id() ?? 1,
            ]);

            // 9. Sincronizar con PeriodResult
            $this->syncWithPeriodResult($periodResult, $finalScore, $gradingSystem);

            return $recovery;
        });
    }

    /**
     * Actualiza una recuperación existente (solo si está PENDING o CANCELLED).
     */
    public function updateRecovery(Recovery $recovery, array $data): Recovery
    {
        return DB::transaction(function () use ($recovery, $data) {
            // 1. Bloquear edición si ya está aprobada o fallida
            if (in_array($recovery->status, ['APPROVED', 'FAILED'])) {
                throw ValidationException::withMessages([
                    'recovery_id' => 'No se puede modificar una recuperación que ya ha sido aprobada o fallida.'
                ]);
            }

            $enrollment = $recovery->enrollment()->with('section.academicYear.gradingSystem')->first();
            $gradingSystem = $enrollment->section->academicYear->gradingSystem;
            $passingScore = (float) $gradingSystem->passing_score;

            // 2. Calcular la nota final
            $recoveryScore = $data['recovery_score'] ?? $recovery->recovery_score;
            $calculationModel = self::CALCULATION_MINIMUM;
            $finalScore = $this->calculateFinalScore($recovery->previous_score, $recoveryScore, $passingScore, $calculationModel);

            // 3. Determinar el estado
            $status = $finalScore >= $passingScore ? 'APPROVED' : 'FAILED';

            // 4. Actualizar la recuperación
            $recovery->update([
                'recovery_score'  => $recoveryScore,
                'final_score'     => $finalScore,
                'recovery_date'   => $data['recovery_date'] ?? $recovery->recovery_date,
                'activities_done' => $data['activities_done'] ?? $recovery->activities_done,
                'achievements'    => $data['achievements'] ?? $recovery->achievements,
                'observations'    => $data['observations'] ?? $recovery->observations,
                'status'          => $status,
            ]);

            // 5. Sincronizar con PeriodResult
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
     * Cancela una recuperación y restaura el PeriodResult a su estado original.
     */
    public function cancelRecovery(Recovery $recovery): Recovery
    {
        return DB::transaction(function () use ($recovery) {
            if ($recovery->status === 'CANCELLED') {
                throw ValidationException::withMessages([
                    'recovery_id' => 'Esta recuperación ya está cancelada.'
                ]);
            }

            // 1. Actualizar el estado de la recuperación
            $recovery->update([
                'status' => 'CANCELLED',
            ]);

            // 2. Restaurar el PeriodResult a la nota original
            $enrollment = $recovery->enrollment()->with('section.academicYear.gradingSystem')->first();
            $gradingSystem = $enrollment->section->academicYear->gradingSystem;
            $periodResult = PeriodResult::where('enrollment_id', $recovery->enrollment_id)
                ->where('period_id', $recovery->period_id)
                ->where('course_subject_id', $recovery->course_subject_id)
                ->first();

            if ($periodResult) {
                $this->syncWithPeriodResult($periodResult, $recovery->previous_score, $gradingSystem);
            }

            return $recovery;
        });
    }

    /**
     * Calcula la nota final basado en el modelo de cálculo.
     */
    private function calculateFinalScore(float $previousScore, float $recoveryScore, float $passingScore, string $model): float
    {
        switch ($model) {
            case self::CALCULATION_REPLACE:
                // Modelo 1: Nota de recuperación reemplaza la original
                return $recoveryScore;

            case self::CALCULATION_MINIMUM:
                // Modelo 2: Si aprueba, usa la nota mínima aprobatoria
                if ($recoveryScore >= $passingScore) {
                    return $passingScore;
                }
                return $recoveryScore;

            case self::CALCULATION_AVERAGE:
                // Modelo 3: Promedio entre nota original y recuperación
                return ($previousScore + $recoveryScore) / 2;

            default:
                return $recoveryScore;
        }
    }

    /**
     * Sincroniza el resultado de la recuperación con la tabla de resultados de periodo.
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
     * Obtiene las recuperaciones de una sección y periodo.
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

    /**
     * Verifica si un estudiante es elegible para recuperación.
     */
    public function isEligibleForRecovery(int $enrollmentId, int $courseSubjectId, int $periodId): array
    {
        $enrollment = Enrollment::with('section.academicYear.gradingSystem')->findOrFail($enrollmentId);
        $period = Period::findOrFail($periodId);
        $gradingSystem = $enrollment->section->academicYear->gradingSystem;

        if (!$gradingSystem) {
            return ['eligible' => false, 'reason' => 'No hay un sistema de calificación configurado.'];
        }

        // Verificar que el periodo esté cerrado
        if ($period->status !== 'CLOSED') {
            return ['eligible' => false, 'reason' => 'El periodo aún no está cerrado.'];
        }

        // Verificar que exista un resultado de periodo
        $periodResult = PeriodResult::where('enrollment_id', $enrollmentId)
            ->where('period_id', $periodId)
            ->where('course_subject_id', $courseSubjectId)
            ->first();

        if (!$periodResult) {
            return ['eligible' => false, 'reason' => 'No se encontró un resultado de periodo para esta materia.'];
        }

        // Verificar que la materia esté perdida
        $passingScore = (float) $gradingSystem->passing_score;
        if ((float) $periodResult->subject_average >= $passingScore) {
            return ['eligible' => false, 'reason' => 'La materia ya está aprobada.'];
        }

        // Verificar que no exista una recuperación anterior
        $existingRecovery = Recovery::where('enrollment_id', $enrollmentId)
            ->where('course_subject_id', $courseSubjectId)
            ->where('period_id', $periodId)
            ->where('status', '!=', 'CANCELLED')
            ->first();

        if ($existingRecovery) {
            return ['eligible' => false, 'reason' => 'Ya existe una recuperación registrada.'];
        }

        return [
            'eligible' => true,
            'previous_score' => $periodResult->subject_average,
            'passing_score' => $passingScore,
        ];
    }
}
