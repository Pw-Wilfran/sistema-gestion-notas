<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\AcademicYear;
use App\Models\Institution;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearService
{
    /**
     * Crea un nuevo año académico.
     * Si ya existe un año ACTIVE en la institución, rechaza la creación con 422.
     * Sincroniza explícitamente is_active con status.
     */
    public function store(array $data): AcademicYear
    {
        $institutionId = $data['institution_id'] ?? Auth::user()?->institution_id;
        if ($institutionId && !isset($data['institution_id'])) {
            $data['institution_id'] = $institutionId;
        }

        $isRequestingActive = (($data['status'] ?? null) === AcademicYearStatus::ACTIVE->value
            || ($data['status'] ?? null) === 'ACTIVE');

        // Sincronizar is_active estrictamente con status
        $data['is_active'] = $isRequestingActive;

        return DB::transaction(function () use ($data, $institutionId, $isRequestingActive) {
            if ($institutionId) {
                Institution::where('id', $institutionId)->lockForUpdate()->first();
            }

            if ($isRequestingActive) {
                $hasActiveYear = AcademicYear::where('status', AcademicYearStatus::ACTIVE->value)
                    ->when(
                        $institutionId,
                        fn ($q) => $q->where('institution_id', $institutionId),
                        fn ($q) => $q->whereNull('institution_id')
                    )
                    ->exists();

                if ($hasActiveYear) {
                    throw ValidationException::withMessages([
                        'academic_year' => 'Ya existe un año académico activo en esta institución. Debe cerrarse antes de crear uno nuevo.',
                    ]);
                }
            }

            $academicYear = AcademicYear::create($data);

            return $academicYear;
        });
    }

    /**
     * Actualiza un año académico.
     * Si se cambia el status a ACTIVE, valida que no haya otro año activo en la institución.
     * Si se intenta CERRAR, valida que no haya períodos abiertos.
     * Sincroniza explícitamente is_active con status.
     */
    public function update(AcademicYear $academicYear, array $data): AcademicYear
    {
        unset($data['institution_id']);

        if ($academicYear->status === AcademicYearStatus::CLOSED->value || $academicYear->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede modificar un año académico cerrado (histórico).',
            ]);
        }

        $newStatus = $data['status'] ?? null;

        if ($newStatus === AcademicYearStatus::CLOSED->value || $newStatus === 'CLOSED') {
            $this->ensureCanBeClosed($academicYear);
        }

        if ($newStatus === AcademicYearStatus::INACTIVE->value || $newStatus === 'INACTIVE') {
            $this->ensureCanBeDeactivated($academicYear);
        }

        // Sincronizar is_active estrictamente con status
        if ($newStatus !== null) {
            $data['is_active'] = ($newStatus === AcademicYearStatus::ACTIVE->value || $newStatus === 'ACTIVE');
        } elseif (array_key_exists('is_active', $data)) {
            $data['is_active'] = ($academicYear->status === AcademicYearStatus::ACTIVE->value || $academicYear->status === 'ACTIVE');
        }

        return DB::transaction(function () use ($academicYear, $data, $newStatus) {
            if ($academicYear->institution_id) {
                Institution::where('id', $academicYear->institution_id)->lockForUpdate()->first();
            }

            if ($newStatus === AcademicYearStatus::ACTIVE->value || $newStatus === 'ACTIVE') {
                $hasOtherActive = AcademicYear::where('status', AcademicYearStatus::ACTIVE->value)
                    ->where('id', '!=', $academicYear->id)
                    ->when(
                        $academicYear->institution_id,
                        fn ($q) => $q->where('institution_id', $academicYear->institution_id),
                        fn ($q) => $q->whereNull('institution_id')
                    )
                    ->exists();

                if ($hasOtherActive) {
                    throw ValidationException::withMessages([
                        'academic_year' => 'Ya existe un año académico activo en esta institución. Debe cerrarse antes de activar otro.',
                    ]);
                }
            }

            $academicYear->update($data);

            return $academicYear->fresh();
        });
    }

    /**
     * Elimina un año académico.
     * Solo se puede eliminar si está INACTIVE y no tiene dependencias académicas.
     */
    public function delete(AcademicYear $academicYear): void
    {
        if ($academicYear->status !== AcademicYearStatus::INACTIVE->value && $academicYear->status !== 'INACTIVE') {
            throw ValidationException::withMessages([
                'academic_year' => 'Solo se puede eliminar un año académico en estado INACTIVE.',
            ]);
        }

        $hasDependencies = $academicYear->periods()->exists()
            || $academicYear->sections()->exists()
            || $academicYear->enrollments()->exists()
            || $academicYear->academicAssignments()->exists()
            || $academicYear->academicEvents()->exists();

        if ($hasDependencies) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede eliminar el año académico porque contiene dependencias académicas asociadas (períodos, secciones, matrículas, asignaciones o eventos).',
            ]);
        }

        try {
            $academicYear->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede eliminar el año académico debido a restricciones de integridad referencial.',
            ]);
        }
    }

    /**
     * Activa un año académico específico.
     * PATCH /academic-years/{id}/activate
     *
     * Si ya existe otro año ACTIVE en la institución, rechaza con 422.
     * No desactiva automáticamente el año anterior.
     */
    public function activate(AcademicYear $academicYear): AcademicYear
    {
        if ($academicYear->status === AcademicYearStatus::CLOSED->value || $academicYear->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede activar un año académico que ya está cerrado.',
            ]);
        }

        return DB::transaction(function () use ($academicYear) {
            if ($academicYear->institution_id) {
                Institution::where('id', $academicYear->institution_id)->lockForUpdate()->first();
            }

            $hasOtherActive = AcademicYear::where('status', AcademicYearStatus::ACTIVE->value)
                ->where('id', '!=', $academicYear->id)
                ->when(
                    $academicYear->institution_id,
                    fn ($q) => $q->where('institution_id', $academicYear->institution_id),
                    fn ($q) => $q->whereNull('institution_id')
                )
                ->exists();

            if ($hasOtherActive) {
                throw ValidationException::withMessages([
                    'academic_year' => 'Ya existe un año académico activo en esta institución. Debe cerrarse antes de activar otro.',
                ]);
            }

            $academicYear->update([
                'status'    => AcademicYearStatus::ACTIVE->value,
                'is_active' => true,
            ]);

            return $academicYear->fresh();
        });
    }

    /**
     * Cierra un año académico (estado histórico permanente).
     * PATCH /academic-years/{id}/close
     *
     * Reglas:
     *  - No puede haber períodos abiertos (is_active = true) vinculados al año.
     *  - No se puede volver a activar desde este Service (requiere acción explícita).
     */
    public function close(AcademicYear $academicYear): AcademicYear
    {
        $this->ensureCanBeClosed($academicYear);

        return DB::transaction(function () use ($academicYear) {
            if ($academicYear->institution_id) {
                Institution::where('id', $academicYear->institution_id)->lockForUpdate()->first();
            }

            $academicYear->update([
                'status'    => AcademicYearStatus::CLOSED->value,
                'is_active' => false,
            ]);

            return $academicYear->fresh();
        });
    }

    // ─── Guards de reglas de negocio ─────────────────────────────────────────

    /**
     * Valida que no existan períodos abiertos antes de cerrar el año.
     */
    private function ensureCanBeClosed(AcademicYear $academicYear): void
    {
        $openPeriodsCount = $academicYear->periods()
            ->where('status', '!=', 'CLOSED')
            ->count();

        if ($openPeriodsCount > 0) {
            throw ValidationException::withMessages([
                'academic_year' => "No se puede cerrar el año académico: tiene {$openPeriodsCount} período(s) abierto(s). Ciérralos primero.",
            ]);
        }
    }

    /**
     * Valida que no se desactive el único año ACTIVE de la institución.
     * Si solo hay uno activo, no puede quedarse sin ningún año activo.
     */
    private function ensureCanBeDeactivated(AcademicYear $academicYear): void
    {
        $isCurrentlyActive = ($academicYear->status === AcademicYearStatus::ACTIVE->value || $academicYear->status === 'ACTIVE');

        if (!$isCurrentlyActive) {
            return; // Solo aplica si actualmente está ACTIVE
        }

        $totalActive = AcademicYear::where('status', AcademicYearStatus::ACTIVE->value)
            ->when(
                $academicYear->institution_id,
                fn ($q) => $q->where('institution_id', $academicYear->institution_id),
                fn ($q) => $q->whereNull('institution_id')
            )
            ->count();

        if ($totalActive <= 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede cambiar el año académico activo a inactivo. Para finalizar el ciclo lectivo, debe cerrarse una vez concluidos sus períodos.',
            ]);
        }
    }
}
