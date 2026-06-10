<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'student'           => $this->enrollment->student->user->full_name ?? 'N/A',
            'subject'           => $this->courseSubject->subject->name ?? 'N/A',
            'period'            => $this->period->name ?? 'N/A',
            'average'           => (float) $this->subject_average,
            'status'            => $this->approval_status,
            'performance_level' => $this->gradingScale->name ?? 'N/A',
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}
