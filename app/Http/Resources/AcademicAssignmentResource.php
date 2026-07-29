<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DTO detallado para GET /assignments/{id}.
 * Incluye toda la información relevante para una vista de detalle.
 */
class AcademicAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var \App\Models\AcademicAssignment $this */
        return [
            'id' => $this->id,

            'teacher' => $this->when($this->relationLoaded('teacher') && $this->teacher, [
                'id'        => $this->teacher->id,
                'full_name' => trim($this->teacher->user->first_name . ' ' . $this->teacher->user->last_name),
                'document'  => $this->teacher->document,
            ]),

            'course_subject' => $this->when($this->relationLoaded('courseSubject') && $this->courseSubject, [
                'id'      => $this->courseSubject->id,
                'course'  => [
                    'id'   => $this->courseSubject->course?->id,
                    'name' => $this->courseSubject->course?->name,
                ],
                'subject' => [
                    'id'   => $this->courseSubject->subject?->id,
                    'name' => $this->courseSubject->subject?->name,
                    'code' => $this->courseSubject->subject?->code,
                ],
                'weekly_hours' => $this->courseSubject->weekly_hours,
                'annual_hours' => $this->courseSubject->annual_hours,
            ]),

            'section' => $this->when($this->relationLoaded('section') && $this->section, [
                'id'   => $this->section->id,
                'name' => $this->section->name,
            ]),

            'rotation_group' => $this->when(
                $this->relationLoaded('rotationGroup'),
                $this->rotationGroup ? [
                    'id'   => $this->rotationGroup->id,
                    'name' => $this->rotationGroup->name,
                ] : null
            ),

            'is_active'  => $this->is_active,

            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
        ];
    }
}

