<?php

namespace App\Services;

use App\Models\Recovery;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\GradingScale;
use App\Enums\RecoveryStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RecoveryService
{
    public function __construct(
        protected RecoveryBusinessRules $rules,
        protected RecoveryCalculator $calculator,
        protected AuditService $audit,
        protected FinalSubjectResultService $finalSubjectResultService,
        protected FinalResultService $finalResultService
    ) {}

    /**
     * Registra una recuperación para un estudiante.
     */
    public function saveRecovery(array $data): Recovery
    {
        return DB::transaction(function () use ($data) {
            // 1. Validar reglas de negocio
            $validation = $this->rules->validateEligibility(
                $data['enrollment_id'],
                $data['assignment_id'],
                $data['period_id'],
                $data['teacher_id'],
                isset($data['recovery_score']) ? (float) $data['recovery_score'] : null
            );

            // 2. Validar duplicados
            $this->rules->validateNoDuplicate(
                $data['enrollment_id'],
                $data['assignment_id'],
                $data['period_id']
            );

            // 3. Calcular la nota final
            $recoveryScore = (float) $data['recovery_score'];
            $finalScore = $this->calculator->calculateFinalScore(
                $validation['previous_score'], 
                $recoveryScore, 
                $validation['passing_score'], 
                RecoveryCalculator::CALCULATION_MINIMUM
            );

            // 4. Determinar estado
            $status = $finalScore >= $validation['passing_score'] 
                ? RecoveryStatus::COMPLETED 
                : RecoveryStatus::PENDING; // O COMPLETED incluso si falló, dependiendo de la regla del colegio. Asumiremos COMPLETED ya que se realizó.
            $status = RecoveryStatus::COMPLETED; // Toda recuperación registrada está completada.

            // 5. Crear registro de recuperación
            $recovery = Recovery::create([
                'institution_id'    => $validation['assignment']->institution_id,
                'enrollment_id'     => $data['enrollment_id'],
                'assignment_id'     => $data['assignment_id'],
                'period_id'         => $data['period_id'],
                'teacher_id'        => $data['teacher_id'],
                'previous_score'    => $validation['previous_score'],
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

            // 6. Sincronizar con PeriodResult
            $this->syncWithPeriodResult($validation['period_result'], $finalScore, $validation['grading_system']);

            // 7. Auditoría
            $this->audit->log('recoveries', 'CREATE', null, $recovery->toArray());

            return $recovery;
        });
    }

    /**
     * Actualiza una recuperación existente.
     */
    public function updateRecovery(Recovery $recovery, array $data): Recovery
    {
        return DB::transaction(function () use ($recovery, $data) {
            if ($recovery->status === RecoveryStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'recovery_id' => 'No se puede modificar una recuperación cancelada.'
                ]);
            }

            $validation = $this->rules->validateEligibility(
                $recovery->enrollment_id,
                $recovery->assignment_id,
                $recovery->period_id,
                $recovery->teacher_id,
                isset($data['recovery_score']) ? (float) $data['recovery_score'] : null
            );

            $oldData = $recovery->toArray();

            $recoveryScore = $data['recovery_score'] ?? $recovery->recovery_score;
            $finalScore = $this->calculator->calculateFinalScore(
                $recovery->previous_score, 
                $recoveryScore, 
                $validation['passing_score']
            );

            $recovery->update([
                'recovery_score'  => $recoveryScore,
                'final_score'     => $finalScore,
                'recovery_date'   => $data['recovery_date'] ?? $recovery->recovery_date,
                'activities_done' => $data['activities_done'] ?? $recovery->activities_done,
                'achievements'    => $data['achievements'] ?? $recovery->achievements,
                'observations'    => $data['observations'] ?? $recovery->observations,
                'status'          => RecoveryStatus::COMPLETED,
            ]);

            $this->syncWithPeriodResult($validation['period_result'], $finalScore, $validation['grading_system']);

            $this->audit->log('recoveries', 'UPDATE', $oldData, $recovery->fresh()->toArray());

            return $recovery;
        });
    }

    /**
     * Cancela una recuperación y restaura el PeriodResult a su estado original.
     */
    public function cancelRecovery(Recovery $recovery): Recovery
    {
        return DB::transaction(function () use ($recovery) {
            if ($recovery->status === RecoveryStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'recovery_id' => 'Esta recuperación ya está cancelada.'
                ]);
            }

            $validation = $this->rules->validateEligibility(
                $recovery->enrollment_id,
                $recovery->assignment_id,
                $recovery->period_id,
                $recovery->teacher_id
            );

            $oldData = $recovery->toArray();

            $recovery->update([
                'status' => RecoveryStatus::CANCELLED,
            ]);

            $this->syncWithPeriodResult($validation['period_result'], $recovery->previous_score, $validation['grading_system']);

            $this->audit->log('recoveries', 'CANCEL', $oldData, $recovery->fresh()->toArray());

            return $recovery;
        });
    }

    /**
     * Sincroniza el resultado de la recuperación con PERIOD_RESULT y dispara
     * la recalculación en cascada de FINAL_SUBJECT_RESULT y FINAL_RESULT
     * si todos los períodos del año académico ya están cerrados.
     *
     * Flujo: Recovery → PERIOD_RESULT → FINAL_SUBJECT_RESULT → FINAL_RESULT
     */
    private function syncWithPeriodResult(PeriodResult $periodResult, float $finalScore, $gradingSystem): void
    {
        // 1. Actualizar PERIOD_RESULT con la nota de la recuperación
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $finalScore)
            ->where('max_score', '>=', $finalScore)
            ->first();

        $periodResult->update([
            'subject_average'  => round($finalScore, $gradingSystem->decimal_places ?? 2),
            'grading_scale_id' => $scale?->id,
            'approval_status'  => $finalScore >= $gradingSystem->passing_score ? 'APPROVED' : 'FAILED',
        ]);

        // 2. Disparar recalculación en cascada solo si TODOS los períodos del año
        //    ya están cerrados. Si hay períodos abiertos, la recuperación solo
        //    afecta el PERIOD_RESULT y los resultados finales se calcularán
        //    cuando se cierren los períodos restantes.
        $this->triggerCascadeRecalculation($periodResult, $gradingSystem);
    }

    /**
     * Recalcula FINAL_SUBJECT_RESULT y FINAL_RESULT si todos los períodos
     * del año académico ya están cerrados (estado CLOSED).
     *
     * Esta condición garantiza que:
     * - No se lanzan excepciones de validación por períodos abiertos.
     * - El boletín siempre refleja los resultados consolidados correctamente.
     * - Una recuperación tardía actualiza toda la cadena de resultados.
     */
    private function triggerCascadeRecalculation(PeriodResult $periodResult, $gradingSystem): void
    {
        $enrollmentId    = $periodResult->enrollment_id;
        $courseSubjectId = $periodResult->course_subject_id;

        // Obtener el año académico a través del período
        $period = Period::with('academicYear')->find($periodResult->period_id);

        if (!$period || !$period->academicYear) {
            return;
        }

        $academicYearId = $period->academic_year_id;

        // Verificar si todos los períodos del año están cerrados
        $hasOpenPeriods = Period::where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->where('status', '!=', 'CLOSED')
            ->exists();

        if ($hasOpenPeriods) {
            // El año aún tiene períodos activos: la recuperación modifica el
            // PERIOD_RESULT pero los resultados finales se calcularán cuando
            // se complete el cierre del año académico. No hay que hacer nada más.
            Log::info("Recovery: PERIOD_RESULT actualizado para enrollment={$enrollmentId}, subject={$courseSubjectId}. " .
                      "Recalculación de resultados finales pendiente (hay períodos abiertos).");
            return;
        }

        // Todos los períodos están cerrados: recalcular en cascada
        try {
            // Paso A: Recalcular resultado final de la materia
            $this->finalSubjectResultService->calculateForStudentAndSubject(
                $enrollmentId,
                $courseSubjectId
            );

            Log::info("Recovery: FINAL_SUBJECT_RESULT recalculado para enrollment={$enrollmentId}, subject={$courseSubjectId}.");

            // Paso B: Recalcular resultado final general del estudiante
            $this->finalResultService->calculateForStudent($enrollmentId);

            // Paso C: Recalcular el ranking de la sección (ya que el promedio cambió)
            $enrollment = \App\Models\Enrollment::find($enrollmentId);
            if ($enrollment) {
                $this->finalResultService->calculateRanking($enrollment->section_id);
            }

            Log::info("Recovery: FINAL_RESULT y ranking recalculados para enrollment={$enrollmentId}.");

        } catch (\Exception $e) {
            // Logueamos el error sin romper la transacción principal de la recuperación.
            // La recuperación ya fue guardada correctamente; el recálculo final
            // puede reintentarse manualmente si fuera necesario.
            Log::error("Recovery: Error en recalculación en cascada para enrollment={$enrollmentId}: " . $e->getMessage());
        }
    }
}
