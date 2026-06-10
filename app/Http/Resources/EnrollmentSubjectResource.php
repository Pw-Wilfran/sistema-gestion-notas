<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentSubjectResource extends JsonResource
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
            'course_subject_id' => $this->course_subject_id,
            'rotation_group_id' => $this->rotation_group_id,
            'enrollment'        => new EnrollmentResource($this->whenLoaded('enrollment')),
            'course_subject'    => new CourseSubjectResource($this->whenLoaded('courseSubject')),
            'rotation_group'    => new RotationGroupResource($this->whenLoaded('rotationGroup')),
            'type'              => $this->type,
            'status'            => $this->status,
            'selected_at'       => $this->selected_at?->toDateString(),
            'is_active'         => $this->is_active,
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),

        ];
    }
}
