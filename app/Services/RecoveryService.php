<?php

namespace App\Services;

use App\Models\Recovery;
use App\Models\PeriodResult;
use App\Models\GradingScale;
use App\Enums\RecoveryStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RecoveryService
{
    public function __construct(
        protected RecoveryBusinessRules $rules,
        protected RecoveryCalculator $calculator,
        protected AuditService $audit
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
                $data['teacher_id']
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
                $recovery->teacher_id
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
     * Sincroniza el resultado de la recuperación con la tabla de resultados de periodo.
     */
    private function syncWithPeriodResult(PeriodResult $periodResult, float $finalScore, $gradingSystem): void
    {
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $finalScore)
            ->where('max_score', '>=', $finalScore)
            ->first();

        $periodResult->update([
            'subject_average'  => round($finalScore, $gradingSystem->decimal_places ?? 2),
            'grading_scale_id' => $scale?->id,
            'approval_status'  => $finalScore >= $gradingSystem->passing_score ? 'APPROVED' : 'FAILED',
        ]);
        
        // TODO: En un futuro, disparar recalculación de FinalSubjectResult y FinalResult (FinalResultService)
    }
}
