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
            'course_subject_id' => ['prohibited'],
            'type'              => ['sometimes', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => ['sometimes', 'string', 'min:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.prohibited'        => 'No se permite modificar el docente de la observación.',
            'enrollment_id.prohibited'     => 'No se permite modificar la matrícula de la observación.',
            'period_id.prohibited'         => 'No se permite modificar el período de la observación.',
            'course_subject_id.prohibited' => 'No se permite modificar la materia de la observación.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->has('course_subject_id')) {
                $validator->errors()->add('course_subject_id', 'No se permite modificar la materia de la observación.');
            }
        });
    }
}
