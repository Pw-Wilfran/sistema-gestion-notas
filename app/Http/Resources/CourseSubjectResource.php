<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseSubjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,

            // ── Claves foráneas (útiles para forms) ──────────────────────
            'course_id'     => $this->course_id,
            'subject_id'    => $this->subject_id,

            // ── Relaciones cargadas (eager-loaded) ───────────────────────
            'course'        => new CourseResource($this->whenLoaded('course')),
            'subject'       => new SubjectResource($this->whenLoaded('subject')),

            // ── Configuración horaria y académica ────────────────────────
            'weekly_hours'  => (int) $this->weekly_hours,
            'annual_hours'  => (int) $this->annual_hours,
            'passing_score' => (float) $this->passing_score,

            // ── Flags de estado ──────────────────────────────────────────
            'is_required'   => (bool) $this->is_required,
            'is_active'     => (bool) $this->is_active,
        ];
    }
}
