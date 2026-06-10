<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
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
            'assignment_id'    => $this->assignment_id,
            'period_id'        => $this->period_id,
            'assignment'       => new AcademicAssignmentResource($this->whenLoaded('assignment')),
            'period'           => new PeriodResource($this->whenLoaded('period')),
            'name'             => $this->name,
            'type'             => $this->type,
            'percentage'       => $this->percentage,
            'max_score'        => $this->max_score,
            'due_date'         => $this->due_date?->toDateString(),
            'calculation_type' => $this->calculation_type,
            'is_active'        => $this->is_active,
            'created_at'       => $this->created_at?->toDateTimeString(),
            'updated_at'       => $this->updated_at?->toDateTimeString(),
        ];
    }
}
