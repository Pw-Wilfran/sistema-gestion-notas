<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'enrollment_id'     => $this->enrollment_id,
            'enrollment'        => new EnrollmentResource($this->whenLoaded('enrollment')),
            'activity_id'       => $this->activity_id,
            'activity'          => new ActivityResource($this->whenLoaded('activity')),
            'course_subject_id' => $this->course_subject_id,
            'value'             => $this->value,
            'graded_by'         => $this->graded_by,
            'teacher'           => new UserResource($this->whenLoaded('teacher')),
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
