<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'classroom'        => $this->classroom,
            'capacity'         => $this->capacity,
            'academic_program' => $this->academic_program,
            'shift'            => $this->shift?->value ?? $this->shift,
            'is_active'        => $this->is_active,
            'enrollments_count'=> $this->whenCounted('enrollments'),
            'course'           => new CourseResource($this->whenLoaded('course')),
            'academic_year'    => new AcademicYearResource($this->whenLoaded('academicYear')),
            'director_teacher' => new TeacherResource($this->whenLoaded('directorTeacher')),
        ];
    }
}
