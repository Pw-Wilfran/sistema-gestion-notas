<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicAssignmentRequest extends FormRequest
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
            // Solo se permite cambiar el docente o el estado en un update
            'teacher_id' => [
                'sometimes',
                'integer',
                Rule::exists('teachers', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
            'rotation_group_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('rotation_groups', 'id')
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $rotationGroupId = $this->input('rotation_group_id');
                if ($rotationGroupId) {
                    $assignment = $this->route('assignment');
                    $sectionId = is_object($assignment)
                        ? $assignment->section_id
                        : \App\Models\AcademicAssignment::find($assignment)?->section_id;

                    if ($sectionId) {
                        $rotationGroup = \App\Models\RotationGroup::select('id', 'section_id')->find($rotationGroupId);
                        if ($rotationGroup && $rotationGroup->section_id !== $sectionId) {
                            $validator->errors()->add(
                                'rotation_group_id',
                                'El grupo de rotación no pertenece a la sección seleccionada.'
                            );
                        }
                    }
                }
            }
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.exists'        => 'El docente no existe o está inactivo.',
            'rotation_group_id.exists' => 'El grupo de rotación no existe o está inactivo.',
        ];
    }
}
