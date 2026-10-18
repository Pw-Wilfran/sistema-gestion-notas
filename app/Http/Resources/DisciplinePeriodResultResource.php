<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisciplinePeriodResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $scale = $this->resolveGradingScale();

        return [
            'id'             => $this->id,
            'institution_id' => $this->institution_id,
            'enrollment_id'  => $this->enrollment_id,
            'period_id'      => $this->period_id,
            'teacher_id'     => $this->teacher_id,
            'score'          => (float) $this->score,
            'scale_name'     => $scale?->name,
            'scale_id'       => $scale?->id,
            'created_at'     => $this->created_at?->toIso8601String(),
            'updated_at'     => $this->updated_at?->toIso8601String(),
        ];
    }
}
