<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecoveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'student'           => $this->enrollment->student->user->full_name ?? 'N/A',
            'subject'           => $this->assignment->courseSubject->subject->name ?? 'N/A',
            'period'            => $this->period->name ?? 'N/A',
            'teacher'           => $this->teacher->user->full_name ?? 'N/A',
            'previous_score'    => (float) $this->previous_score,
            'recovery_score'    => (float) $this->recovery_score,
            'final_score'       => (float) $this->final_score,
            'recovery_date'     => $this->recovery_date?->toDateString(),
            'status'            => $this->status->value,
            'attempt_number'    => $this->attempt_number,
            'created_by'        => $this->creator->full_name ?? 'Sistema',
            'observations'      => $this->observations,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}
