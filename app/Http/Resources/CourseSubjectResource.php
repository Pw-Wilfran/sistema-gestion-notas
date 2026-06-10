<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseSubjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'course_id'     => $this->course_id,
            'subject_id'    => $this->subject_id,
            'subject'       => new SubjectResource($this->whenLoaded('subject')),
            'weekly_hours'  => $this->weekly_hours,
            'annual_hours'  => $this->annual_hours,
            'passing_score' => $this->passing_score,
            'is_required'   => $this->is_required,
            'is_active'     => $this->is_active,
        ];
    }
}
