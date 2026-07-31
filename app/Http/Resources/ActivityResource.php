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
            'assignment'       => [
                'id' => $this->assignment_id,
            ],
            'period'           => [
                'id'     => $this->period_id,
                'name'   => $this->period?->name,
                'number' => $this->period?->number,
            ],
            'name'             => $this->name,
            'type'             => $this->type,
            'percentage'       => (float) $this->percentage,
            'max_score'        => (float) $this->max_score,
            'due_date'         => $this->due_date?->toDateString(),
            'calculation_type' => $this->calculation_type,
            'is_active'        => (bool) $this->is_active,
            'grades_count'     => $this->grades_count ?? 0,
            'can_delete'       => ($this->grades_count ?? 0) === 0,
            'created_at'       => $this->created_at?->toDateTimeString(),
            'updated_at'       => $this->updated_at?->toDateTimeString(),
        ];
    }
}
