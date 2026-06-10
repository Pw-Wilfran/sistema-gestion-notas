<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Registro masivo de asistencia para un grupo/asignación en una fecha.
     */
    public function storeBulk(array $data): void
    {
        $this->ensurePeriodIsOpen($data['period_id']);

        DB::transaction(function () use ($data) {
            foreach ($data['attendances'] as $att) {
                $this->ensureStudentBelongsToAssignment($att['enrollment_id'], $data['assignment_id']);
                
                Attendance::updateOrCreate(
                    [
                        'enrollment_id' => $att['enrollment_id'],
                        'assignment_id' => $data['assignment_id'],
                        'date'          => $data['date'],
                    ],
                    [
                        'period_id'   => $data['period_id'],
                        'status'      => $att['status'],
                        'observation' => $att['observation'] ?? null,
                    ]
                );
            }
        });
    }

    /**
     * Crear una asistencia individual.
     */
    public function create(array $data): Attendance
    {
        $this->ensurePeriodIsOpen($data['period_id']);
        $this->ensureStudentBelongsToAssignment($data['enrollment_id'], $data['assignment_id']);
        $this->ensureNoDuplicate($data['enrollment_id'], $data['assignment_id'], $data['date']);

        return Attendance::create($data);
    }

    /**
     * Actualizar una asistencia.
     */
    public function update(Attendance $attendance, array $data): Attendance
    {
        if (isset($data['period_id'])) {
            $this->ensurePeriodIsOpen($data['period_id']);
        } else {
            $this->ensurePeriodIsOpen($attendance->period_id);
        }

        $attendance->update($data);
        return $attendance->fresh();
    }

    /**
     * Eliminar una asistencia.
     */
    public function delete(Attendance $attendance): void
    {
        $this->ensurePeriodIsOpen($attendance->period_id);
        $attendance->delete();
    }

    /**
     * Obtiene el reporte de asistencia por asignación y periodo.
     */
    public function getReportByAssignment(int $assignmentId, ?int $periodId = null)
    {
        return Attendance::with(['enrollment.student.user'])
            ->where('assignment_id', $assignmentId)
            ->when($periodId, fn($q) => $q->where('period_id', $periodId))
            ->orderBy('date', 'desc')
            ->get();
    }

    /**
     * Regla: El estudiante debe pertenecer al grupo de la asignación.
     */
    private function ensureStudentBelongsToAssignment(int $enrollmentId, int $assignmentId): void
    {
        $enrollment = \App\Models\Enrollment::findOrFail($enrollmentId);
        $assignment = \App\Models\AcademicAssignment::findOrFail($assignmentId);

        if ($enrollment->section_id !== $assignment->section_id) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'El estudiante no pertenece al grupo asignado a esta materia.'
            ]);
        }
    }

    /**
     * Regla: No duplicar asistencia el mismo día.
     */
    private function ensureNoDuplicate(int $enrollmentId, int $assignmentId, string $date, ?int $ignoreId = null): void
    {
        $exists = Attendance::where('enrollment_id', $enrollmentId)
            ->where('assignment_id', $assignmentId)
            ->where('date', $date)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'date' => 'Ya existe un registro de asistencia para este estudiante en la fecha seleccionada.'
            ]);
        }
    }

    /**
     * Regla: El periodo debe estar abierto.
     */
    private function ensurePeriodIsOpen(int $periodId): void
    {
        $period = Period::findOrFail($periodId);
        if ($period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se pueden realizar cambios en la asistencia porque el periodo académico está cerrado.'
            ]);
        }
    }
}
