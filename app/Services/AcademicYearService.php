<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearService
{
    /**
     * Crea un nuevo año académico.
     * Si se crea como ACTIVE, desactiva el anterior automáticamente.
     */
    public function store(array $data): AcademicYear
    {
        return DB::transaction(function () use ($data) {

            if (($data['status'] ?? null) === AcademicYearStatus::ACTIVE->value) {
                $this->deactivateAllActive();
            }

            return AcademicYear::create($data);
        });
    }

    /**
     * Actualiza un año académico.
     * Si se cambia el status a ACTIVE, desactiva el resto en la misma transacción.
     * Si se intenta CERRAR, valida que no haya períodos abiertos.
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

        if ($newStatus === AcademicYearStatus::CLOSED->value) {
            $this->ensureCanBeClosed($academicYear);
        }

        if ($newStatus === AcademicYearStatus::INACTIVE->value) {
            $this->ensureCanBeDeactivated($academicYear);
        }

        DB::transaction(function () use ($academicYear, $data, $newStatus) {

            if ($newStatus === AcademicYearStatus::ACTIVE->value) {
                $this->deactivateAllActive(exceptId: $academicYear->id);
            }

            $academicYear->update($data);
        });

        return $academicYear->fresh();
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
     * Activa un año académico específico y desactiva todos los demás.
     * PATCH /academic-years/{id}/activate
     */
    public function activate(AcademicYear $academicYear): AcademicYear
    {
        if ($academicYear->status === AcademicYearStatus::CLOSED->value) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede activar un año académico que ya está cerrado.',
            ]);
        }

        DB::transaction(function () use ($academicYear) {

            $this->deactivateAllActive(exceptId: $academicYear->id);

            $academicYear->update([
                'status'    => AcademicYearStatus::ACTIVE->value,
                'is_active' => true,
            ]);
        });

        return $academicYear->fresh();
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

        $academicYear->update([
            'status'    => AcademicYearStatus::CLOSED->value,
            'is_active' => false,
        ]);

        return $academicYear->fresh();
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
     * Valida que no se desactive el único año ACTIVE del sistema.
     * Si solo hay uno activo, no puede quedarse sin ningún año activo.
     */
    private function ensureCanBeDeactivated(AcademicYear $academicYear): void
    {
        $isCurrentlyActive = $academicYear->status === AcademicYearStatus::ACTIVE->value;

        if (!$isCurrentlyActive) {
            return; // Solo aplica si actualmente está ACTIVE
        }

        $totalActive = AcademicYear::where('status', AcademicYearStatus::ACTIVE->value)->count();

        if ($totalActive <= 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'No se puede desactivar el único año académico activo. Activa otro primero.',
            ]);
        }
    }

    // ─── Helpers privados ────────────────────────────────────────────────────

    /**
     * Pone en INACTIVE todos los años con status ACTIVE,
     * opcionalmente excluyendo un ID.
     */
    private function deactivateAllActive(?int $exceptId = null): void
    {
        AcademicYear::query()
            ->where('status', AcademicYearStatus::ACTIVE->value)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update([
                'status'    => AcademicYearStatus::INACTIVE->value,
                'is_active' => false,
            ]);
    }
}
