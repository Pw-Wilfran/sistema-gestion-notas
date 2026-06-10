<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicEventResource extends JsonResource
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
            'academic_year_id' => $this->academic_year_id,
            'academic_year'    => new AcademicYearResource($this->whenLoaded('academicYear')),
            'title'            => $this->title,
            'description'      => $this->description,
            'start_date'       => $this->start_date?->toDateString(),
            'end_date'         => $this->end_date?->toDateString(),
            'type'             => $this->type,
            'created_by'       => $this->created_by,
            'creator'          => new UserResource($this->whenLoaded('creator')),
            'is_active'        => $this->is_active,
            'created_at'       => $this->created_at?->toDateTimeString(),
        ];
    }
}
