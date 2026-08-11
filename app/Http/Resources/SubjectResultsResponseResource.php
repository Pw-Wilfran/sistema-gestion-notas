<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResultsResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $assignment = $this->resource['assignment'];
        $period = $this->resource['period'];
        $results = $this->resource['results'];

        $teacherName = trim(($assignment->teacher->user->first_name ?? $assignment->teacher->first_name) . ' ' . ($assignment->teacher->user->last_name ?? $assignment->teacher->last_name));

        return [
            'assignment' => [
                'id' => $assignment->id,
                'subject' => $assignment->courseSubject->subject->name ?? '',
                'course' => $assignment->courseSubject->course->name ?? '',
                'section' => $assignment->section->name ?? '',
                'teacher' => $teacherName,
            ],
            'period' => [
                'id' => $period->id,
                'name' => $period->name,
            ],
            'students' => $results->map(function ($result) {
                $student = $result->enrollment->student;
                return [
                    'enrollment_id' => $result->enrollment_id,
                    'student' => [
                        'id' => $student->id,
                        'name' => $student->user->first_name ?? $student->first_name,
                        'last_name' => $student->user->last_name ?? $student->last_name,
                    ],
                    'average' => $result->subject_average,
                    'approval_status' => $result->approval_status,
                    'performance_level' => $result->gradingScale ? $result->gradingScale->name : null,
                ];
            })->values()->all(),
        ];
    }
}
