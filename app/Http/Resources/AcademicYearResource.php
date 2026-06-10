<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicYearResource extends JsonResource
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
            'grading_system_id' => $this->grading_system_id,
            'grading_system'    => new GradingSystemResource($this->whenLoaded('gradingSystem')),
            'institution_id'    => $this->institution_id,
            'institution'       => new InstitutionResource($this->whenLoaded('institution')),
            'year'              => $this->year,
            'status'            => $this->status,
            'is_active'         => $this->is_active,
            'start_date'        => $this->start_date?->toDateString(),
            'end_date'          => $this->end_date?->toDateString(),
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
