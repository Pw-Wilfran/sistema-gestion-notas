<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     *
     * NOTA: academic_year_id viene de la ruta ({academic_year}).
     *       status, is_active y list_number los asigna el backend.
     */
    public function rules(): array
    {
        /** @var \App\Models\User $user */
        $user = $this->user();

        return [
            'student_id'      => ['required', 'integer', Rule::exists('students', 'id')->where('institution_id', $user->institution_id)],
            'section_id'      => ['required', 'integer', Rule::exists('sections', 'id')->where('institution_id', $user->institution_id)],
            'enrollment_date' => ['required', 'date'],
            'observations'    => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required'      => 'El estudiante es obligatorio.',
            'student_id.exists'        => 'El estudiante seleccionado no existe.',
            'section_id.required'      => 'La sección es obligatoria.',
            'section_id.exists'        => 'La sección seleccionada no existe.',
            'enrollment_date.required' => 'La fecha de matrícula es obligatoria.',
            'enrollment_date.date'     => 'La fecha de matrícula no es válida.',
        ];
    }
}
