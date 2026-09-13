<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DTO plano para la lista de asignaciones (GET /academic-years/{id}/assignments).
 * Pensado para tablas en el frontend: sin anidar objetos innecesarios.
 */
class AcademicAssignmentListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var \App\Models\AcademicAssignment $this */
        return [
            'id'               => $this->id,

            'teacher_id'       => $this->teacher_id,
            'teacher_name'     => $this->teacher?->user
                                    ? trim($this->teacher->user->first_name . ' ' . $this->teacher->user->last_name)
                                    : null,

            'course_subject_id' => $this->course_subject_id,
            'subject'          => $this->courseSubject?->subject?->name,
            'subject_code'     => $this->courseSubject?->subject?->code,
            'weekly_hours'     => $this->courseSubject?->weekly_hours,
            'course'           => $this->courseSubject?->course?->name,

            'section_id'       => $this->section_id,
            'section'          => $this->section?->name,
            // course_id de la sección: necesario para que Angular filtre course_subjects
            // localmente con computed() sin volver a llamar al backend
            'section_course_id' => $this->section?->course_id,

            'rotation_group_id' => $this->rotation_group_id,
            'rotation_group'   => $this->rotationGroup?->name,

            'students_count'   => $this->getStudentsCount(),

            'is_active'        => $this->is_active,
        ];
    }
}
