<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summaryService = app(\App\Services\StudentSummaryService::class);
        $attendanceService = app(\App\Services\AttendanceService::class);
        
        // Obtenemos el resumen académico (Promedio y Estado)
        $academicSummary = $summaryService->make($this->resource);
        
        // Obtenemos estadísticas de asistencia
        $attendanceStats = $attendanceService->getStudentStats($this->id);

        return [
            'id'              => $this->id,
            'student_id'      => $this->student_id,
            'section_id'      => $this->section_id,
            'academic_year_id'=> $this->academic_year_id,
            'status'          => $this->status,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'list_number'     => $this->list_number,
            'is_active'       => $this->is_active,
            
            // 1. Estudiante (Información completa)
            'student_name'    => $this->student?->user?->full_name,
            'student'         => new StudentResource($this->whenLoaded('student')),
            
            // 2. Curso (Nombre del grado + sección)
            'course_name'     => $this->section?->course?->name . ' - ' . $this->section?->name,
            'section'         => new SectionResource($this->whenLoaded('section')),
            
            // 3. Promedio (Calculado desde el resumen)
            'average'         => $academicSummary->average,
            'performance'     => $academicSummary->performance,
            
            // 4. Asistencia (Resumen de faltas)
            'attendance'      => [
                'total_absences' => $attendanceStats['absent'],
                'percentage'     => $attendanceStats['percentage'],
            ],
            
            // 5. Estado (Académico y de Matrícula)
            'academic_status' => $academicSummary->status ?? 'EN CURSO',
            'is_promoted'     => $academicSummary->is_promoted,

            'academic_year'   => new AcademicYearResource($this->whenLoaded('academicYear')),
            'created_at'      => $this->created_at?->toDateTimeString(),
            'updated_at'      => $this->updated_at?->toDateTimeString(),
            
            'enrollment_subjects' => EnrollmentSubjectResource::collection(
                $this->whenLoaded('enrollmentSubjects')
            ),
        ];
    }
}
