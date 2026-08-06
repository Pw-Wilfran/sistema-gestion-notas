<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceDayResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Se espera que $this contenga:
     * - assignment (AcademicAssignment)
     * - period (Period)
     * - date (string)
     * - students (Collection de Enrollments con su relation 'attendance')
     */
    public function toArray(Request $request): array
    {
        return [
            'assignment' => [
                'id'      => $this->resource['assignment']->id,
                'teacher' => $this->resource['assignment']->teacher->user->full_name ?? null,
                'subject' => $this->resource['assignment']->courseSubject->subject->name ?? null,
            ],
            'period' => [
                'id'   => $this->resource['period']->id,
                'name' => $this->resource['period']->name,
            ],
            'date' => $this->resource['date'],
            'students' => $this->resource['students']->map(function ($enrollment) {
                // $enrollment->attendance puede ser null si no hay registro aún
                $attendance = $enrollment->attendance;

                return [
                    'enrollment_id' => $enrollment->id,
                    'student'       => $enrollment->student->user->full_name ?? 'Desconocido',
                    'list_number'   => $enrollment->list_number ?? null,
                    'attendance'    => $attendance ? [
                        'id'          => $attendance->id,
                        'status'      => $attendance->status->value ?? $attendance->status,
                        'observation' => $attendance->observation,
                    ] : [
                        'id'          => null,
                        'status'      => \App\Enums\AttendanceStatus::PRESENT->value,
                        'observation' => null,
                    ],
                ];
            }),
        ];
    }
}
