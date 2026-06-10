<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinalSubjectResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'student'           => $this->enrollment->student->user->full_name ?? 'N/A',
            'subject'           => $this->courseSubject->subject->name ?? 'N/A',
            'final_average'     => (float) $this->final_average,
            'approval_status'   => $this->approval_status,
            'performance_level' => $this->gradingScale->name ?? 'N/A',
            'periods_failed'    => $this->periods_failed,
            'is_failed'         => (bool) $this->is_failed,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}
