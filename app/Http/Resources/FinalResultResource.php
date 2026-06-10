<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinalResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'student'           => $this->enrollment->student->user->full_name ?? 'N/A',
            'final_average'     => (float) $this->final_average,
            'final_status'      => $this->final_status,
            'performance_level' => $this->gradingScale->name ?? 'N/A',
            'ranking_position'  => $this->ranking_position,
            'failed_subjects'   => $this->failed_subjects,
            'is_promoted'       => (bool) $this->is_promoted,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}
