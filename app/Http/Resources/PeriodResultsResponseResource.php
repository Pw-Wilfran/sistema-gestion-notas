<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodResultsResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $period = $this->resource['period'];
        $section = $this->resource['section'];
        $results = $this->resource['results'];

        // Agrupar resultados por estudiante (enrollment_id)
        $groupedResults = $results->groupBy('enrollment_id')->map(function ($studentResults) {
            $firstResult = $studentResults->first();
            $student = $firstResult->enrollment->student;

            return [
                'enrollment_id' => $firstResult->enrollment_id,
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user->first_name ?? $student->first_name, // fallback
                    'last_name' => $student->user->last_name ?? $student->last_name, // fallback
                ],
                'subjects' => $studentResults->map(function ($result) {
                    return [
                        'course_subject_id' => $result->course_subject_id,
                        'name' => $result->courseSubject->subject->name,
                        'average' => $result->subject_average,
                        'approval_status' => $result->approval_status,
                        'performance_level' => $result->gradingScale ? [
                            'name' => $result->gradingScale->name,
                            'abbreviation' => $result->gradingScale->abbreviation,
                        ] : null,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        return [
            'period' => [
                'id' => $period->id,
                'name' => $period->name,
                'number' => $period->period_number,
                'percentage' => $period->percentage,
            ],
            'section' => [
                'id' => $section->id,
                'name' => $section->name,
                'course' => $section->course->name ?? '',
            ],
            'results' => $groupedResults,
        ];
    }
}
