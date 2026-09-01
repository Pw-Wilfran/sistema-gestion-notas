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
        $this->ensureYearIsActive($assignment->academic_year_id);
        $this->ensurePeriodBelongsToYear($data['period_id'], $assignment->academic_year_id);
        $this->ensurePercentageDoesNotExceed($assignment, $data['period_id'], $data['percentage']);

        return DB::transaction(function () use ($assignment, $data) {
            return Activity::create([
                'assignment_id'    => $assignment->id,
                'period_id'        => $data['period_id'],
                'name'             => $data['name'],
                'type'             => $data['type'],
                'percentage'       => $data['percentage'],
                'max_score'        => $data['max_score'] ?? 5.00,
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
        $this->ensureYearIsActive($activity->assignment->academic_year_id);

        // Si se cambia el porcentaje, verificar que el total no supere 100
        if (isset($data['percentage']) && (float) $data['percentage'] !== (float) $activity->percentage) {
            $this->ensurePercentageDoesNotExceed(
                $activity->assignment,
                $activity->period_id,
                $data['percentage'],
                excludeActivityId: $activity->id
            );
        }

        // No se puede editar una actividad que ya tiene notas registradas (solo nombre/fecha)
        if ($activity->hasGrades()) {
            $safeFields = ['name', 'due_date', 'is_active'];
            $data = array_intersect_key($data, array_flip($safeFields));
        }

        $activity->update($data);

        return $activity->fresh();
    }

    // ─────────────────────────────────────────
    //  DELETE (soft deactivate)
    // ─────────────────────────────────────────

    public function deactivate(Activity $activity): Activity
    {
        if ($activity->hasGrades()) {
            throw ValidationException::withMessages([
                'activity' => 'No se puede eliminar una actividad que ya tiene notas registradas.',
            ]);
        }

        $activity->update(['is_active' => false]);

        return $activity->fresh();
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
}