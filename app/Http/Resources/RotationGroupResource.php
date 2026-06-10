<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RotationGroupResource extends JsonResource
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
            'section_id'       => $this->section_id,
            'academic_year_id' => $this->academic_year_id,
            'section'          => new SectionResource($this->whenLoaded('section')),
            'academic_year'    => new AcademicYearResource($this->whenLoaded('academicYear')),
            'name'             => $this->name,
            'description'      => $this->description,
            'is_active'        => $this->is_active,
            'created_at'       => $this->created_at?->toDateTimeString(),
            'updated_at'       => $this->updated_at?->toDateTimeString(),
        ];
    }
}
