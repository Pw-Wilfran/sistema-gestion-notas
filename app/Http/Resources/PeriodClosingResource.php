<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodClosingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_id' => $this->period_id,
            'period' => new PeriodResource($this->whenLoaded('period')),
            'closed_by' => $this->closed_by,
            'closedBy' => new UserResource($this->whenLoaded('closedBy')),
            'closed_at' => $this->closed_at?->toDateTimeString(),
            'observations' => $this->observations,
            'grades_closed' => (bool) $this->grades_closed,
            'recoveries_enabled' => (bool) $this->recoveries_enabled,
            'total_students' => $this->total_students,
            'total_results_generated' => $this->total_results_generated,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
