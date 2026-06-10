<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradingSystemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'type'           => $this->type,
            'min_value'      => $this->min_value,
            'max_value'      => $this->max_value,
            'passing_score'  => $this->passing_score,
            'decimal_places' => $this->decimal_places,
            'is_active'      => $this->is_active,
            'scales'         => GradingScaleResource::collection($this->whenLoaded('gradingScales')),
        ];
    }
}
