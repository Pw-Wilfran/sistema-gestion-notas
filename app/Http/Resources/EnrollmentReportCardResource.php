<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentReportCardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // El reporte card estará cargado en la relación si existe
        $reportCard = $this->reportCards->first();
        $status = $reportCard ? 'GENERATED' : 'NOT_GENERATED';

        return [
            'enrollment_id' => $this->id,
            'student' => [
                'id' => $this->student->id ?? null,
                'name' => $this->student->user->name ?? null,
                'last_name' => $this->student->user->last_name ?? null,
                'full_name' => $this->student->user->full_name ?? null,
            ],
            'course' => [
                'id' => $this->section->course->id ?? null,
                'name' => $this->section->course->name ?? null,
            ],
            'section' => [
                'id' => $this->section->id ?? null,
                'name' => $this->section->name ?? null,
            ],
            'academic_year' => [
                'id' => $this->academicYear->id ?? null,
                'year' => $this->academicYear->year ?? null,
            ],
            'report_card' => $reportCard ? [
                'id' => $reportCard->id,
                'report_type' => $reportCard->report_type,
                'period_id' => $reportCard->period_id,
                'generated_at' => $reportCard->generated_at ? $reportCard->generated_at->toIso8601String() : null,
            ] : null,
            'status' => $status,
        ];
    }
}
