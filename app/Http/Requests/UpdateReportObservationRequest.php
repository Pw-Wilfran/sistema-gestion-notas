<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id'     => ['prohibited'],
            'period_id'         => ['prohibited'],
            'teacher_id'        => ['prohibited'],
            'course_subject_id' => ['sometimes', 'nullable', 'exists:course_subjects,id'],
            'type'              => ['sometimes', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => ['sometimes', 'string', 'min:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.prohibited'    => 'No se permite modificar el docente de la observación.',
            'enrollment_id.prohibited' => 'No se permite modificar la matrícula de la observación.',
            'period_id.prohibited'     => 'No se permite modificar el período de la observación.',
        ];
    }
}
