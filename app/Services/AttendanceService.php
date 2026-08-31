<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Guarda masivamente asistencias validando la coherencia institucional, 
     * académica y de periodo, de manera atómica (fail-fast).
     */
    public function bulkStore(AcademicAssignment $assignment, int $periodId, string $date, array $attendances, int $teacherUserId, int $institutionId): int
    {
        // 1. Autorización: la asignación debe pertenecer a este profesor
        $assignment->load('teacher');
        
        if ($assignment->teacher->user_id !== $teacherUserId) {
            throw ValidationException::withMessages([
                'assignment' => 'No tienes permiso para registrar asistencia en esta asignación.',
            ]);
        }

        if ($assignment->institution_id !== $institutionId) {
            throw ValidationException::withMessages(['institution' => 'Inconsistencia institucional en la asignación.']);
        }
        
        if (!$assignment->is_active) {
            throw ValidationException::withMessages(['assignment' => 'La asignación académica no está activa.']);
        }

        // 2. Coherencia del Periodo
        $period = Period::with('periodClosing')->findOrFail($periodId);
        
        if ($period->institution_id !== $institutionId || $period->academic_year_id !== $assignment->academic_year_id) {
             throw ValidationException::withMessages(['period' => 'Inconsistencia institucional o de año académico en el periodo.']);
        }
        
        if (!$period->is_active) {
            throw ValidationException::withMessages(['period' => 'El periodo académico está inactivo.']);
        }

        if ($period->periodClosing) {
             throw ValidationException::withMessages(['period' => 'El periodo académico está cerrado.']);
        }

        // 3. Validación de Enrollments (Fail-fast atómico)
        $requestedEnrollmentIds = collect($attendances)->pluck('enrollment_id')->unique()->toArray();
        
        $validEnrollments = Enrollment::whereIn('id', $requestedEnrollmentIds)
            ->where('institution_id', $institutionId)
            ->where('section_id', $assignment->section_id)
            ->where('academic_year_id', $assignment->academic_year_id)
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();
            
        $invalidIds = array_diff($requestedEnrollmentIds, $validEnrollments);
        
        if (!empty($invalidIds)) {
            throw ValidationException::withMessages([
                'enrollments' => 'Uno o más estudiantes son inválidos (fuera de sección, año, tenant o inactivos). IDs inválidos: ' . implode(', ', $invalidIds),
            ]);
        }
        
        // 4. Bulk Persist (Upsert)
        $upsertData = [];
        $now = now()->toDateTimeString();
        
        foreach ($attendances as $attendanceData) {
            $upsertData[] = [
                'institution_id' => $institutionId,
                'enrollment_id'  => $attendanceData['enrollment_id'],
                'assignment_id'  => $assignment->id,
                'period_id'      => $periodId,
                'date'           => $date,
                'status'         => $attendanceData['status'],
                'observation'    => $attendanceData['observation'] ?? null,
                'recorded_by'    => $teacherUserId, // This creates it initially
                'updated_by'     => $teacherUserId, // It's updated by the same user
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        DB::transaction(function () use ($upsertData) {
            Attendance::upsert(
                $upsertData,
                ['enrollment_id', 'assignment_id', 'date'], 
                ['status', 'observation', 'updated_by', 'updated_at'] 
            );
        });
        
        return count($upsertData);
    }
    public function getStudentHistory(int $enrollmentId, array $filters)
    {
        $query = Attendance::where('enrollment_id', $enrollmentId)
            ->with(['enrollment']);
            
        if (isset($filters['period'])) {
            $query->where('period_id', $filters['period']);
        }
        
        if (isset($filters['assignment'])) {
            $query->where('assignment_id', $filters['assignment']);
        }
        
        if (isset($filters['from'])) {
            $query->where('date', '>=', $filters['from']);
        }
        
        if (isset($filters['to'])) {
            $query->where('date', '<=', $filters['to']);
        }
        
        return $query->orderBy('date', 'desc')->get();
    }

    public function getStudentStats(int $enrollmentId, ?int $periodId = null)
    {
        $query = Attendance::where('enrollment_id', $enrollmentId);
        
        if ($periodId) {
            $query->where('period_id', $periodId);
        }
        
        $stats = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
            
        $total = array_sum($stats);
        
        return [
            'total' => $total,
            'present' => $stats['PRESENT'] ?? 0,
            'absent' => $stats['ABSENT'] ?? 0,
            'late' => $stats['LATE'] ?? 0,
            'justified' => $stats['JUSTIFIED'] ?? 0,
            'attendance_percentage' => $total > 0 ? round((($stats['PRESENT'] ?? 0) + ($stats['LATE'] ?? 0) + ($stats['JUSTIFIED'] ?? 0)) / $total * 100, 2) : 0,
        ];
    }
}
