<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Section;
use App\Models\AcademicAssignment;

class StoreAcademicAssignmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $institutionId = $this->user()->institution_id;

        return [
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('teachers', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
            'course_subject_id' => [
                'required',
                'integer',
                // course_subjects doesn't have institution_id? 
                // Ah wait, it has BelongsToInstitution trait so it has institution_id.
                Rule::exists('course_subjects', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
            'section_id' => [
                'required',
                'integer',
                Rule::exists('sections', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
            'rotation_group_id' => [
                'nullable',
                'integer',
                Rule::exists('rotation_groups', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
        ];
    }

    /**
     * Validaciones adicionales después de las reglas base.
     * Necesario porque MySQL no detecta duplicados NULL con índice único compuesto.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                // ── Guard 1: Coincidencia año académico ↔ sección ─────────────────────
                $yearId    = (int) $this->route('academic_year');
                $sectionId = (int) $this->input('section_id');

                if ($sectionId) {
                    $section = Section::select('id', 'academic_year_id')
                        ->find($sectionId);

                    if ($section && $section->academic_year_id !== $yearId) {
                        $validator->errors()->add(
                            'section_id',
                            'La sección no pertenece al año académico seleccionado.'
                        );
                    }
                }

                // ── Guard 2: Coincidencia grupo de rotación ↔ sección ──────────────────
                $rotationGroupId = $this->input('rotation_group_id');
                if ($rotationGroupId && $sectionId) {
                    $rotationGroup = \App\Models\RotationGroup::select('id', 'section_id')->find($rotationGroupId);
                    if ($rotationGroup && $rotationGroup->section_id !== $sectionId) {
                        $validator->errors()->add(
                            'rotation_group_id',
                            'El grupo de rotación no pertenece a la sección seleccionada.'
                        );
                    }
                }

                // ── Guard 3: Duplicado con rotation_group_id = NULL ───────────────────
                // MySQL permite múltiples NULLs en índices únicos; lo validamos a mano.
                if ($validator->errors()->isEmpty()) {
                    $rotationGroupId  = $this->input('rotation_group_id');
                    $courseSubjectId  = (int) $this->input('course_subject_id');

                    if (is_null($rotationGroupId)) {
                        $exists = AcademicAssignment::where('academic_year_id',  $yearId)
                            ->where('section_id',        $sectionId)
                            ->where('course_subject_id', $courseSubjectId)
                            ->whereNull('rotation_group_id')
                            ->where('is_active', true)
                            ->exists();

                        if ($exists) {
                            $validator->errors()->add(
                                'course_subject_id',
                                'Ya existe una asignación activa para esta materia, sección y año académico.'
                            );
                        }
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.exists'        => 'El docente no existe o está inactivo.',
            'course_subject_id.exists' => 'La materia del curso no existe o está inactiva.',
            'section_id.exists'        => 'La sección no existe o está inactiva.',
            'rotation_group_id.exists' => 'El grupo de rotación no existe o está inactivo.',
        ];
    }
}
