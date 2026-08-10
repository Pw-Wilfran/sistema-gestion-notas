<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecoveryFormResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'enrollment_id'  => $this['enrollment_id'],
            'student_name'   => $this['student_name'],
            'previous_score' => $this['previous_score'],
            'passing_score'  => $this['passing_score'],
        ];
    }
}
