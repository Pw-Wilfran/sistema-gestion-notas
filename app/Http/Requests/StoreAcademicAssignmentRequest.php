<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        return [
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('teachers', 'id')->where('is_active', true),
            ],
            'course_subject_id' => [
                'required',
                'integer',
                Rule::exists('course_subjects', 'id')->where('is_active', true),
            ],
            'section_id' => [
                'required',
                'integer',
                Rule::exists('sections', 'id')->where('is_active', true),
            ],
            'rotation_group_id' => [
                'nullable',
                'integer',
                Rule::exists('rotation_groups', 'id')->where('is_active', true),
            ],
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
