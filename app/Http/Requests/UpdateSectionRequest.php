<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;



class UpdateSectionRequest extends FormRequest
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
        $sectionId = $this->route('section')->id;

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

    public function withValidator(mixed $validator): void
    {
        $validator->after(function ($v) {

            $sectionId = $this->route('section')->id;

            $exists = \App\Models\Section::where('course_id', $this->course_id)
                ->where('academic_year_id', $this->academic_year_id)
                ->where('name', $this->name)
                ->where('id', '!=', $sectionId)
                ->exists();

            if ($exists) {
                $v->errors()->add(
                    'name',
                    'Ya existe una sección con ese nombre para este grado y año.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'course_id.required'        => 'El grado es obligatorio.',
            'academic_year_id.required' => 'El año académico es obligatorio.',
            'name.required'             => 'El nombre de la sección es obligatorio.',
            'capacity.required'         => 'La capacidad es obligatoria.',
            'shift.in'                  => 'La jornada debe ser MORNING, AFTERNOON o FULL.',
        ];
    }
}
