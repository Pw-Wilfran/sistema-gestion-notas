<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'student_id'      => $this->student_id,
            'section_id'      => $this->section_id,
            'academic_year_id'=> $this->academic_year_id,
            'student'         => new StudentResource($this->whenLoaded('student')),
            'section'         => new SectionResource($this->whenLoaded('section')),
            'academic_year'   => new AcademicYearResource($this->whenLoaded('academicYear')),
            'status'          => $this->status,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'list_number'     => $this->list_number,
            'is_active'       => $this->is_active,
            'created_at'      => $this->created_at?->toDateTimeString(),
            'updated_at'      => $this->updated_at?->toDateTimeString(),
            
            'user' => new UserResource(
                $this->whenLoaded('user')
            ),

            'enrollment_subjects' => EnrollmentSubjectResource::collection(
                $this->whenLoaded('enrollmentSubjects')
            ),
        ];
    }
}
