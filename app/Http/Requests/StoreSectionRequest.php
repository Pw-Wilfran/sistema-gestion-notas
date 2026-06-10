<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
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
            'course_id'           => ['required', 'integer', 'exists:courses,id'],
            'academic_year_id'    => ['required', 'integer', 'exists:academic_years,id'],
            'director_teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'name'                => ['required', 'string', 'max:10'],
            'classroom'           => ['nullable', 'string', 'max:60'],
            'capacity'            => ['required', 'integer', 'min:1', 'max:100'],
            'academic_program'    => ['nullable', 'string', 'max:100'],
            'shift'               => ['required', Rule::in(['MORNING', 'AFTERNOON', 'FULL'])],
            'is_active'           => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required'        => 'El grado es obligatorio.',
            'course_id.exists'          => 'El grado seleccionado no existe.',
            'academic_year_id.required' => 'El año académico es obligatorio.',
            'academic_year_id.exists'   => 'El año académico seleccionado no existe.',
            'director_teacher_id.exists'=> 'El docente director no existe.',
            'name.required'             => 'El nombre de la sección es obligatorio.',
            'capacity.required'         => 'La capacidad es obligatoria.',
            'capacity.min'              => 'La capacidad mínima es 1.',
            'shift.required'            => 'La jornada es obligatoria.',
            'shift.in'                  => 'La jornada debe ser MORNING, AFTERNOON o FULL.',
        ];
    }
}
