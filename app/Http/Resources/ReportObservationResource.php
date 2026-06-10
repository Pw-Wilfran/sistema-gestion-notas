<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportObservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'enrollment_id'     => $this->enrollment_id,
            'enrollment'        => new EnrollmentResource($this->whenLoaded('enrollment')),
            'period_id'         => $this->period_id,
            'period'            => new PeriodResource($this->whenLoaded('period')),
            'teacher_id'        => $this->teacher_id,
            'teacher'           => new TeacherResource($this->whenLoaded('teacher')),
            'course_subject_id' => $this->course_subject_id,
            'course_subject'    => new CourseSubjectResource($this->whenLoaded('courseSubject')),
            'type'              => $this->type,
            'observation'       => $this->observation,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}
