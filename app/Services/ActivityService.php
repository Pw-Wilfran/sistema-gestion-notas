<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\Activity;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    // ─────────────────────────────────────────
    //  CREATE
    // ─────────────────────────────────────────

    public function create(AcademicAssignment $assignment, array $data): Activity
    {
        return DB::transaction(function () use ($assignment, $data) {
            $lockedAssignment = AcademicAssignment::where('id', $assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureYearIsActive($lockedAssignment->academic_year_id);
            $this->ensurePeriodBelongsToYear($data['period_id'], $lockedAssignment->academic_year_id);
            $this->ensurePeriodIsNotClosed($data['period_id']);
            $this->ensurePercentageDoesNotExceed($lockedAssignment, $data['period_id'], (float) $data['percentage']);

            return Activity::create([
                'assignment_id'    => $lockedAssignment->id,
                'period_id'        => $data['period_id'],
                'name'             => $data['name'],
                'type'             => $data['type'],
                'percentage'       => $data['percentage'],
                'max_score'        => $data['max_score'] ?? ($lockedAssignment->academicYear->gradingSystem?->max_value ?? 10.00),
                'due_date'         => $data['due_date'] ?? null,
                'calculation_type' => $data['calculation_type'],
                'is_active'        => true,
            ]);
        });
    }

    // ─────────────────────────────────────────
    //  UPDATE
    // ─────────────────────────────────────────

    public function update(Activity $activity, array $data): Activity
    {
        return DB::transaction(function () use ($activity, $data) {
            $lockedAssignment = AcademicAssignment::where('id', $activity->assignment_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureYearIsActive($lockedAssignment->academic_year_id);
            $this->ensurePeriodIsNotClosed($activity->period_id);

            // Si se cambia el porcentaje, verificar que el total no supere 100
            if (isset($data['percentage']) && (float) $data['percentage'] !== (float) $activity->percentage) {
                $this->ensurePercentageDoesNotExceed(
                    $lockedAssignment,
                    $activity->period_id,
                    (float) $data['percentage'],
                    excludeActivityId: $activity->id
                );
            }

            // No se puede editar una actividad que ya tiene notas registradas (solo nombre/fecha)
            if ($activity->hasGrades()) {
                if (array_key_exists('is_active', $data) && filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) === false) {
                    throw ValidationException::withMessages([
                        'is_active' => 'No se puede desactivar una actividad que ya tiene notas registradas.',
                    ]);
                }

                $safeFields = ['name', 'due_date'];
                $data = array_intersect_key($data, array_flip($safeFields));
            }

            $activity->update($data);

            return $activity->fresh();
        });
    }

    // ─────────────────────────────────────────
    //  DELETE (soft deactivate)
    // ─────────────────────────────────────────

    public function deactivate(Activity $activity): Activity
    {
        return DB::transaction(function () use ($activity) {
            AcademicAssignment::where('id', $activity->assignment_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePeriodIsNotClosed($activity->period_id);

            if ($activity->hasGrades()) {
                throw ValidationException::withMessages([
                    'activity' => 'No se puede eliminar una actividad que ya tiene notas registradas.',
                ]);
            }

            $activity->update(['is_active' => false]);

            return $activity->fresh();
        });
    }

    // ─────────────────────────────────────────
    //  QUERIES
    // ─────────────────────────────────────────

    public function listForAssignmentAndPeriod(int $assignmentId, int $periodId)
    {
        return Activity::with(['period:id,name,number'])
            ->forAssignment($assignmentId)
            ->forPeriod($periodId)
            ->active()
            ->orderBy('due_date')
            ->get();
    }

    public function summaryForAssignment(int $assignmentId): array
    {
        $assignment = AcademicAssignment::findOrFail($assignmentId);
        
        $periods = Period::where('academic_year_id', $assignment->academic_year_id)
            ->orderBy('number')
            ->get();
            
        $activities = Activity::forAssignment($assignmentId)
            ->active()
            ->selectRaw('period_id, SUM(percentage) as total_percentage, COUNT(*) as total_activities')
            ->groupBy('period_id')
            ->get()
            ->keyBy('period_id');
            
        return $periods->map(function ($period) use ($activities) {
            $act = $activities->get($period->id);
            $total_percentage = $act ? (float) $act->total_percentage : 0;
            return [
                'period_id'          => $period->id,
                'period_name'        => $period->name ?? ('Período ' . $period->number),
                'total_percentage'   => $total_percentage,
                'remaining'          => 100 - $total_percentage,
                'total_activities'   => $act ? $act->total_activities : 0,
            ];
        })->toArray();
    }

    // ─────────────────────────────────────────
    //  PRIVATE GUARDS
    // ─────────────────────────────────────────

    private function ensureYearIsActive(int $academicYearId): void
    {
        $year = AcademicYear::select('id', 'status')->findOrFail($academicYearId);

        if ($year->status !== AcademicYearStatus::ACTIVE->value) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Solo se pueden crear o editar actividades en un año académico activo.',
            ]);
        }
    }

    /**
     * El período debe pertenecer al año académico de la asignación.
     */
    private function ensurePeriodBelongsToYear(int $periodId, int $academicYearId): void
    {
        $exists = Period::where('id', $periodId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'period_id' => 'El período no pertenece al año académico de esta asignación.',
            ]);
        }
    }

    /**
     * La suma de porcentajes de actividades en un período no puede superar 100%.
     */
    private function ensurePercentageDoesNotExceed(
        AcademicAssignment $assignment,
        int $periodId,
        float $newPercentage,
        ?int $excludeActivityId = null
    ): void {
        $query = Activity::forAssignment($assignment->id)
            ->forPeriod($periodId)
            ->where('is_active', true);

        if ($excludeActivityId) {
            $query->where('id', '!=', $excludeActivityId);
        }

        $currentTotal = (float) $query->sum('percentage');
        $projected    = $currentTotal + $newPercentage;

        if ($projected > 100) {
            $remaining = 100 - $currentTotal;
            throw ValidationException::withMessages([
                'percentage' => "El porcentaje excede el límite. Disponible para este período: {$remaining}%.",
            ]);
        }
    }

    /**
     * Verifica que el período no esté cerrado.
     */
    private function ensurePeriodIsNotClosed(int $periodId): void
    {
        $period = Period::find($periodId);
        if ($period && $period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se puede crear o modificar actividades en un período cerrado.',
            ]);
        }
    }
}