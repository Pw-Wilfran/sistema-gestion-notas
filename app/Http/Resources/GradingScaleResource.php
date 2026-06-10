<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradingScaleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'grading_system_id'  => $this->grading_system_id,
            'name'               => $this->name,
            'abbreviation'       => $this->abbreviation,
            'min_score'          => $this->min_score,
            'max_score'          => $this->max_score,
            'numeric_equivalent' => $this->numeric_equivalent,
            'is_passing'         => $this->is_passing,
            'grading_system'     => new GradingSystemResource($this->whenLoaded('gradingSystem')),
        ];
    }
}
