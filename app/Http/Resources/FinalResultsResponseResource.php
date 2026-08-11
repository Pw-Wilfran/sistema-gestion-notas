<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinalResultsResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $academicYear = $this->resource['academic_year'];
        $section = $this->resource['section'];
        $results = $this->resource['results'];

        return [
            'academic_year' => [
                'id' => $academicYear->id,
                'year' => $academicYear->name ?? $academicYear->year ?? '', // Some models use 'name', some 'year'
            ],
            'section' => [
                'id' => $section->id,
                'name' => $section->name,
            ],
            'results' => $results->map(function ($result) {
                $student = $result->enrollment->student;
                return [
                    'enrollment_id' => $result->enrollment_id,
                    'student' => [
                        'id' => $student->id,
                        'name' => $student->user->first_name ?? $student->first_name,
                        'last_name' => $student->user->last_name ?? $student->last_name,
                    ],
                    'final_average' => $result->final_average,
                    'final_status' => $result->final_status,
                    'performance_level' => $result->gradingScale ? [
                        'name' => $result->gradingScale->name,
                        'abbreviation' => $result->gradingScale->abbreviation,
                    ] : null,
                    'ranking_position' => $result->ranking_position,
                    'is_promoted' => (bool) $result->is_promoted,
                ];
            })->values()->all(),
        ];
    }
}
