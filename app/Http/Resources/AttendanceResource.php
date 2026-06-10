<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'enrollment'    => new EnrollmentResource($this->whenLoaded('enrollment')),
            'assignment_id' => $this->assignment_id,
            'period_id'     => $this->period_id,
            'date'          => $this->date->toDateString(),
            'status'        => $this->status,
            'observation'   => $this->observation,
            'created_at'    => $this->created_at?->toDateTimeString(),
        ];
    }
}
