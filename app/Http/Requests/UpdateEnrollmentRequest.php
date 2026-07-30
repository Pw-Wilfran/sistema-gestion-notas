<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     *
     * NOTA: No se permite cambiar student_id ni academic_year_id.
     *       Eso rompería todas las relaciones históricas (notas, asistencia, etc.).
     *       Solo se puede reubicar de sección, ajustar la fecha u observación, o cambiar estado.
     */
    public function rules(): array
    {
        return [
            'section_id'      => ['sometimes', 'integer', 'exists:sections,id'],
            'enrollment_date' => ['sometimes', 'date'],
            'observations'    => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'section_id.exists'   => 'La sección seleccionada no existe.',
            'enrollment_date.date'=> 'La fecha de matrícula no es válida.',
        ];
    }
}
