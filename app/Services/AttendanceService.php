<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\Attendance;
use App\Models\Period;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Registro masivo de asistencia para un grupo/asignación en una fecha.
     */
    public function storeBulk(array $data): void
    {
        $this->ensurePeriodIsOpen($data['period_id']);
        $this->ensureDateIsInPeriod($data['date'], $data['period_id']);
        $this->ensureAssignmentIsActive($data['assignment_id']);
        $this->ensureYearIsActive($data['assignment_id']);
        $recordedBy = Auth::id();

        DB::transaction(function () use ($data, $recordedBy) {
            foreach ($data['attendances'] as $att) {
                $this->ensureStudentBelongsToAssignment($att['enrollment_id'], $data['assignment_id']);
                $this->ensureEnrollmentIsActive($att['enrollment_id']);
                
                $updateData = [
                    'period_id'   => $data['period_id'],
                    'status'      => $att['status'],
                    'observation' => $att['observation'] ?? null,
                ];
                
                // Solo agregar los campos de auditoría si existen en la BD
                if (Schema::hasColumn('attendances', 'recorded_by')) {
                    $updateData['recorded_by'] = $recordedBy;
                }
                if (Schema::hasColumn('attendances', 'updated_by')) {
                    $updateData['updated_by'] = $recordedBy;
                }
                
                Attendance::updateOrCreate(
                    [
                        'enrollment_id' => $att['enrollment_id'],
                        'assignment_id' => $data['assignment_id'],
                        'date'          => $data['date'],
                    ],
                    $updateData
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
        $this->ensureDateIsInPeriod($data['date'], $data['period_id']);
        $this->ensureAssignmentIsActive($data['assignment_id']);
        $this->ensureYearIsActive($data['assignment_id']);
        $this->ensureEnrollmentIsActive($data['enrollment_id']);
        $this->ensureStudentBelongsToAssignment($data['enrollment_id'], $data['assignment_id']);
        $this->ensureNoDuplicate($data['enrollment_id'], $data['assignment_id'], $data['date']);
        
        if (Schema::hasColumn('attendances', 'recorded_by')) {
            $data['recorded_by'] = Auth::id();
        }
        if (Schema::hasColumn('attendances', 'updated_by')) {
            $data['updated_by'] = Auth::id();
        }

        return Attendance::create($data);
    }

    /**
     * Actualizar una asistencia.
     */
    public function update(Attendance $attendance, array $data): Attendance
    {
        if (isset($data['period_id'])) {
            $this->ensurePeriodIsOpen($data['period_id']);
            if (isset($data['date'])) {
                $this->ensureDateIsInPeriod($data['date'], $data['period_id']);
            }
        } else {
            $this->ensurePeriodIsOpen($attendance->period_id);
            if (isset($data['date'])) {
                $this->ensureDateIsInPeriod($data['date'], $attendance->period_id);
            }
        }
        
        if (Schema::hasColumn('attendances', 'updated_by')) {
            $data['updated_by'] = Auth::id();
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
     * Obtiene estadísticas de asistencia por estudiante.
     */
    public function getStudentStats(int $enrollmentId, ?int $periodId = null): array
    {
        $query = Attendance::where('enrollment_id', $enrollmentId);
        if ($periodId) {
            $query->where('period_id', $periodId);
        }
        
        $stats = $query->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
            
        $total = $query->count();
        $presentes = $stats['PRESENT'] ?? 0;
        $porcentaje = $total > 0 ? ($presentes / $total) * 100 : 0;

        return [
            'total' => $total,
            'present' => $presentes,
            'absent' => $stats['ABSENT'] ?? 0,
            'late' => $stats['LATE'] ?? 0,
            'justified' => $stats['JUSTIFIED'] ?? 0,
            'percentage' => round($porcentaje, 2),
        ];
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

    /**
     * Regla: La fecha debe estar dentro del periodo.
     */
    private function ensureDateIsInPeriod(string $date, int $periodId): void
    {
        $period = Period::findOrFail($periodId);
        if ($date < $period->start_date || $date > $period->end_date) {
            throw ValidationException::withMessages([
                'date' => "La fecha debe estar entre {$period->start_date} y {$period->end_date}."
            ]);
        }
    }

    /**
     * Regla: La matrícula debe estar activa.
     */
    private function ensureEnrollmentIsActive(int $enrollmentId): void
    {
        $enrollment = \App\Models\Enrollment::findOrFail($enrollmentId);
        if (!$enrollment->is_active) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'No se puede registrar asistencia: la matrícula del estudiante está inactiva.'
            ]);
        }
    }

    /**
     * Regla: El año académico de la asignación debe estar activo.
     */
    private function ensureYearIsActive(int $assignmentId): void
    {
        $assignment = \App\Models\AcademicAssignment::select('id', 'academic_year_id')
            ->with(['academicYear:id,status'])
            ->findOrFail($assignmentId);

        if ($assignment->academicYear->status !== AcademicYearStatus::ACTIVE->value) {
            throw ValidationException::withMessages([
                'assignment_id' => 'No se puede registrar asistencia en un año académico que no está activo.',
            ]);
        }
    }

    /**
     * Regla: La asignación debe estar activa.
     */
    private function ensureAssignmentIsActive(int $assignmentId): void
    {
        $assignment = \App\Models\AcademicAssignment::findOrFail($assignmentId);
        if (!$assignment->is_active) {
            throw ValidationException::withMessages([
                'assignment_id' => 'No se puede registrar asistencia: la asignación está inactiva.'
            ]);
        }
    }
}
