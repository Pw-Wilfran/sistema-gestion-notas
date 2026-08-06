<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Period;
use Illuminate\Support\Facades\Auth;

class AttendanceService
{
    protected AttendanceBusinessRules $rules;
    protected AuditService $auditService;

    public function __construct(AttendanceBusinessRules $rules, AuditService $auditService)
    {
        $this->rules = $rules;
        $this->auditService = $auditService;
    }

    /**
     * Registro masivo de asistencia usando Upsert.
     */
    public function storeBulk(array $data): void
    {
        $assignment = AcademicAssignment::findOrFail($data['assignment_id']);
        $period = Period::findOrFail($data['period_id']);

        // Validaciones de orquestación
        $this->rules->validateAssignment($assignment);
        $this->rules->validatePeriod($period, $assignment);
        $this->rules->validateDate($data['date'], $period);

        $upsertData = [];
        $enrollmentIds = array_column($data['students'], 'enrollment_id');
        
        // Cargar todas las matrículas para validarlas en memoria y optimizar consultas
        $enrollments = Enrollment::whereIn('id', $enrollmentIds)->get()->keyBy('id');

        $now = now();
        $userId = Auth::id();

        foreach ($data['students'] as $studentData) {
            $enrollment = $enrollments->get($studentData['enrollment_id']);
            if (!$enrollment) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'students' => "La matrícula {$studentData['enrollment_id']} no existe."
                ]);
            }

            // Validar que el estudiante cumpla las reglas para esta asignación
            $this->rules->validateEnrollment($enrollment, $assignment);

            $upsertData[] = [
                'enrollment_id' => $studentData['enrollment_id'],
                'assignment_id' => $assignment->id,
                'period_id'     => $period->id,
                'date'          => $data['date'],
                'status'        => $studentData['status']->value ?? $studentData['status'], // puede ser objeto Enum o string si viene validado
                'observation'   => $studentData['observation'] ?? null,
                'recorded_by'   => $userId,
                'updated_by'    => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        // Ejecutar upsert masivo (1 sola query)
        Attendance::upsert(
            $upsertData,
            ['enrollment_id', 'assignment_id', 'date'], // Columnas únicas
            ['period_id', 'status', 'observation', 'updated_by', 'updated_at'] // Columnas a actualizar si existe
        );

        $this->auditService->log(
            'attendances',
            'bulk_upsert',
            null,
            ['assignment_id' => $assignment->id, 'date' => $data['date'], 'count' => count($upsertData)]
        );
    }

    /**
     * Actualizar una asistencia individual.
     */
    public function update(Attendance $attendance, array $data): Attendance
    {
        $assignment = $attendance->assignment;
        $period = isset($data['period_id']) ? Period::findOrFail($data['period_id']) : $attendance->period;
        $date = $data['date'] ?? $attendance->date->toDateString();

        $this->rules->validateAssignment($assignment);
        $this->rules->validatePeriod($period, $assignment);
        $this->rules->validateDate($date, $period);
        $this->rules->validateEnrollment($attendance->enrollment, $assignment);

        $oldData = $attendance->toArray();

        $data['updated_by'] = Auth::id();
        $attendance->update($data);

        $this->auditService->log(
            'attendances',
            'update',
            $oldData,
            $attendance->toArray()
        );

        return $attendance->fresh();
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
            'total'      => $total,
            'present'    => $presentes,
            'absent'     => $stats['ABSENT'] ?? 0,
            'late'       => $stats['LATE'] ?? 0,
            'justified'  => $stats['JUSTIFIED'] ?? 0,
            'percentage' => round($porcentaje, 2),
        ];
    }

    /**
     * Obtiene el historial de asistencia de un estudiante con filtros flexibles.
     */
    public function getStudentHistory(int $enrollmentId, array $filters = [])
    {
        $query = Attendance::with(['assignment.courseSubject.subject', 'period'])
            ->where('enrollment_id', $enrollmentId);

        if (!empty($filters['period'])) {
            $query->where('period_id', $filters['period']);
        }
        if (!empty($filters['assignment'])) {
            $query->where('assignment_id', $filters['assignment']);
        }
        if (!empty($filters['from'])) {
            $query->where('date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->where('date', '<=', $filters['to']);
        }

        return $query->orderBy('date', 'desc')->get();
    }
}
