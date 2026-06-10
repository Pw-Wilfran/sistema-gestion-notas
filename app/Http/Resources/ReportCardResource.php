<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportCardResource extends JsonResource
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
            'enrollment_id'     => $this->enrollment_id,
            'enrollment'        => new EnrollmentResource($this->whenLoaded('enrollment')),
            'period_id'         => $this->period_id,
            'period'            => new PeriodResource($this->whenLoaded('period')),
            'generated_by'      => $this->generated_by,
            'generatedBy'       => new UserResource($this->whenLoaded('generatedBy')),
            'generated_at'      => $this->generated_at?->toDateTimeString(),
            'report_path'       => $this->report_path,
            'report_type'       => $this->report_type,
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
