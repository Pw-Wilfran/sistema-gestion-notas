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
        /** @var \App\Models\User $user */
        $user = $this->user();

        return [
            'student_id'      => ['sometimes', 'integer', Rule::exists('students', 'id')->where('institution_id', $user->institution_id)],
            'section_id'      => ['sometimes', 'integer', Rule::exists('sections', 'id')->where('institution_id', $user->institution_id)],
            'status'          => ['sometimes', 'in:ACTIVE,WITHDRAWN,TRANSFERRED'],
            'enrollment_date' => ['sometimes', 'date'],
            'observations'    => ['nullable', 'string', 'max:500'],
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
