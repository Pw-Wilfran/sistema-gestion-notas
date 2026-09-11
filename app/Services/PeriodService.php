<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodService
{
    // ─────────────────────────────────────────────────────────────────────────
    //  STORE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crea un nuevo período dentro de un año académico.
     * Centraliza todas las validaciones de negocio.
     */
    public function store(AcademicYear $academicYear, array $data): Period
    {
        // 1. El año no debe estar CERRADO
        if ($academicYear->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede agregar períodos a un año académico cerrado.',
            ]);
        }

        // 2. Número único por año
        $numberExists = Period::where('academic_year_id', $academicYear->id)
            ->where('number', $data['number'])
            ->exists();

        if ($numberExists) {
            throw ValidationException::withMessages([
                'number' => "Ya existe un período con el número {$data['number']} en este año académico.",
            ]);
        }

        // 3. Nombre único por año
        $nameExists = Period::where('academic_year_id', $academicYear->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])
            ->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'name' => "Ya existe un período con el nombre \"{$data['name']}\" en este año académico.",
            ]);
        }

        // 4. Suma de porcentajes no supera 100
        $currentSum = Period::where('academic_year_id', $academicYear->id)->sum('percentage');
        $newPercentage = (float) $data['percentage'];

        if (($currentSum + $newPercentage) > 100) {
            $remaining = 100 - $currentSum;
            throw ValidationException::withMessages([
                'percentage' => "El porcentaje excede el límite. Los períodos existentes suman {$currentSum}%. El máximo disponible es {$remaining}%.",
            ]);
        }

        // 5. Fechas: inicio < fin ya lo valida el FormRequest
        // 6. Fechas no se cruzan con otros períodos del mismo año
        $this->validateDateOverlap($academicYear->id, $data['start_date'], $data['end_date']);

        // 7. Fechas dentro del rango del año académico (si tiene fechas)
        $this->validateDatesWithinYear($academicYear, $data['start_date'], $data['end_date']);

        return Period::create([
            'academic_year_id' => $academicYear->id,
            'number'           => $data['number'],
            'name'             => $data['name'],
            'percentage'       => $data['percentage'],
            'start_date'       => $data['start_date'],
            'end_date'         => $data['end_date'],
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  UPDATE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Actualiza un período respetando las reglas de negocio por estado.
     */
    public function update(Period $period, array $data): Period
    {
        // Un período CLOSED no puede modificarse en absoluto
        if ($period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period' => 'Un período cerrado no puede modificarse.',
            ]);
        }

        // Un período ACTIVE no puede cambiar porcentaje, fechas ni número
        if ($period->status === 'ACTIVE') {
            $blockedFields = ['percentage', 'start_date', 'end_date', 'number'];
            foreach ($blockedFields as $field) {
                if (isset($data[$field])) {
                    throw ValidationException::withMessages([
                        $field => "No se puede modificar \"{$field}\" en un período activo.",
                    ]);
                }
            }
        }

        // Si se cambia nombre, verificar unicidad en el año
        if (isset($data['name'])) {
            $nameExists = Period::where('academic_year_id', $period->academic_year_id)
                ->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])
                ->where('id', '!=', $period->id)
                ->exists();

            if ($nameExists) {
                throw ValidationException::withMessages([
                    'name' => "Ya existe un período con el nombre \"{$data['name']}\" en este año académico.",
                ]);
            }
        }

        // Si se cambian fechas (solo posible en INACTIVE), verificar cruce
        if (isset($data['start_date']) || isset($data['end_date'])) {
            $startDate = $data['start_date'] ?? $period->start_date->toDateString();
            $endDate   = $data['end_date']   ?? $period->end_date->toDateString();

            $this->validateDateOverlap($period->academic_year_id, $startDate, $endDate, $period->id);

            $academicYear = $period->academicYear;
            $this->validateDatesWithinYear($academicYear, $startDate, $endDate);
        }

        // Si se cambia porcentaje (solo posible en INACTIVE), verificar suma
        if (isset($data['percentage'])) {
            $currentSum = Period::where('academic_year_id', $period->academic_year_id)
                ->where('id', '!=', $period->id)
                ->sum('percentage');

            $newPercentage = (float) $data['percentage'];

            if (($currentSum + $newPercentage) > 100) {
                $remaining = 100 - $currentSum;
                throw ValidationException::withMessages([
                    'percentage' => "El porcentaje excede el límite. Los otros períodos suman {$currentSum}%. El máximo disponible es {$remaining}%.",
                ]);
            }
        }

        $period->update($data);

        return $period->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  ACTIVATE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Activa un período. Devuelve array con info del período anterior.
     */
    public function activate(Period $period): array
    {
        return DB::transaction(function () use ($period) {
            // 1. Primero bloquear el AcademicYear padre
            $academicYear = AcademicYear::where('id', $period->academic_year_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 2. El año académico debe estar ACTIVE
            if ($academicYear->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'period' => 'No se puede activar un período en un año académico que no está activo.',
                ]);
            }

            // 3. Bloquear el Period objetivo dentro de la misma transacción
            $lockedPeriod = Period::where('id', $period->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 4. El período no debe estar CLOSED
            if ($lockedPeriod->status === 'CLOSED') {
                throw ValidationException::withMessages([
                    'period' => 'Un período cerrado no puede activarse.',
                ]);
            }

            // 5. Pre-calcular período anterior para retorno y validación
            $previousPeriodId = null;
            $previous = null;
            if ($lockedPeriod->number > 1) {
                $previous = Period::where('academic_year_id', $academicYear->id)
                    ->where('number', $lockedPeriod->number - 1)
                    ->first();
                $previousPeriodId = $previous?->id;
            }

            // Si ya está ACTIVE, conservar comportamiento actual idempotente
            if ($lockedPeriod->status === 'ACTIVE') {
                return [
                    'current_period'  => $lockedPeriod->id,
                    'previous_period' => $previousPeriodId,
                ];
            }

            // 6. No debe existir otro período ACTIVE en el mismo año
            $activePeriod = Period::where('academic_year_id', $academicYear->id)
                ->where('status', 'ACTIVE')
                ->where('id', '!=', $lockedPeriod->id)
                ->first();

            if ($activePeriod) {
                throw ValidationException::withMessages([
                    'period' => "Ya existe un período activo ({$activePeriod->name}) en este año académico. Ciérralo antes de activar otro.",
                ]);
            }

            // 7. Si no es el primer período, el anterior debe estar CLOSED
            if ($lockedPeriod->number > 1) {
                if ($previous && $previous->status !== 'CLOSED') {
                    throw ValidationException::withMessages([
                        'period' => "El período anterior ({$previous->name}) debe estar cerrado antes de activar este.",
                    ]);
                }
            }

            $lockedPeriod->update([
                'status'    => 'ACTIVE',
                'is_active' => true,
            ]);

            return [
                'current_period'  => $lockedPeriod->fresh()->id,
                'previous_period' => $previousPeriodId,
            ];
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DESTROY
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Elimina un período solo si está INACTIVE y sin actividades.
     */
    public function destroy(Period $period): void
    {
        if ($period->status !== 'INACTIVE') {
            throw ValidationException::withMessages([
                'period' => 'Solo se pueden eliminar períodos en estado INACTIVE.',
            ]);
        }

        $hasActivities = $period->activities()->exists();

        if ($hasActivities) {
            throw ValidationException::withMessages([
                'period' => 'No se puede eliminar el período porque tiene actividades registradas.',
            ]);
        }

        $period->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PERMISSIONS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Calcula los permisos de acción disponibles para un período.
     * Angular solo pinta botones según estos flags.
     *
     * @param bool|null $hasActivities  Pre-calculado para evitar query extra en el listado.
     *                                  Si es null, se consulta a la BD.
     */
    public function getPermissions(Period $period, ?bool $hasActivities = null): array
    {
        $status = $period->status;

        // can_edit: INACTIVE puede editar todo, ACTIVE solo el nombre
        $canEdit = $status === 'INACTIVE' || $status === 'ACTIVE';

        // can_activate: solo si está INACTIVE, el año está ACTIVE y no hay otro período ACTIVE
        $canActivate = false;
        if ($status === 'INACTIVE') {
            $yearIsActive  = $period->academicYear?->status === 'ACTIVE';
            $noOtherActive = !Period::where('academic_year_id', $period->academic_year_id)
                ->where('status', 'ACTIVE')
                ->where('id', '!=', $period->id)
                ->exists();
            $canActivate = $yearIsActive && $noOtherActive;
        }

        // can_close: solo si está ACTIVE
        $canClose = $status === 'ACTIVE';

        // can_delete: solo si está INACTIVE y sin actividades
        $canDelete = false;
        if ($status === 'INACTIVE') {
            // Usa el valor pre-calculado si viene, si no hace la query
            $canDelete = !($hasActivities ?? $period->activities()->exists());
        }

        return [
            'can_edit'     => $canEdit,
            'can_activate' => $canActivate,
            'can_close'    => $canClose,
            'can_delete'   => $canDelete,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  STATISTICS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Calcula estadísticas del período para el detalle (show).
     */
    public function getStatistics(Period $period): array
    {
        $periodId = $period->id;

        $activities = \App\Models\Activity::where('period_id', $periodId)->count();
        $grades     = \App\Models\Grade::whereHas('activity', fn($q) => $q->where('period_id', $periodId))->count();
        $attendance = \App\Models\Attendance::where('period_id', $periodId)->count();
        $observations = \App\Models\ReportObservation::where('period_id', $periodId)->count();

        return [
            'activities'   => $activities,
            'grades'       => $grades,
            'attendance'   => $attendance,
            'observations' => $observations,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verifica que las fechas del nuevo/editado período no se crucen
     * con las fechas de otros períodos del mismo año.
     */
    private function validateDateOverlap(int $academicYearId, string $startDate, string $endDate, ?int $excludeId = null): void
    {
        $query = Period::where('academic_year_id', $academicYearId)
            ->where(function ($q) use ($startDate, $endDate) {
                // Cruce: (start <= endDate) AND (end >= startDate)
                $q->where('start_date', '<=', $endDate)
                  ->where('end_date', '>=', $startDate);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $overlapping = $query->first();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'start_date' => "Las fechas se cruzan con el período \"{$overlapping->name}\" ({$overlapping->start_date->toDateString()} – {$overlapping->end_date->toDateString()}).",
            ]);
        }
    }

    /**
     * Verifica que las fechas estén dentro del rango del año académico
     * (solo si el AcademicYear tiene start_date y end_date definidas).
     */
    private function validateDatesWithinYear(AcademicYear $academicYear, string $startDate, string $endDate): void
    {
        if (!$academicYear->start_date || !$academicYear->end_date) {
            return; // El año no tiene rango definido, no se valida
        }

        $yearStart = $academicYear->start_date->toDateString();
        $yearEnd   = $academicYear->end_date->toDateString();

        if ($startDate < $yearStart || $endDate > $yearEnd) {
            throw ValidationException::withMessages([
                'start_date' => "Las fechas deben estar dentro del año académico ({$yearStart} – {$yearEnd}).",
            ]);
        }
    }
}
