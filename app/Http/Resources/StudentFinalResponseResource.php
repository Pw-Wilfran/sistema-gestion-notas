<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentFinalResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $finalResult = $this->resource['final'];
        $subjectResults = $this->resource['subjects'];
        $enrollment = $this->resource['enrollment'];
        $student = $enrollment->student;

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->user->first_name ?? $student->first_name,
                'last_name' => $student->user->last_name ?? $student->last_name,
            ],
            'section' => $enrollment->section->name ?? '',
            'final' => $finalResult ? [
                'average' => $finalResult->final_average,
                'status' => $finalResult->final_status,
                'ranking_position' => $finalResult->ranking_position,
                'is_promoted' => (bool) $finalResult->is_promoted,
            ] : null,
            'subjects' => $subjectResults->map(function ($subjectResult) {
                return [
                    'subject' => $subjectResult->courseSubject->subject->name ?? '',
                    'final_average' => $subjectResult->final_average,
                    'status' => $subjectResult->approval_status,
                ];
            })->values()->all(),
        ];
    }
}
