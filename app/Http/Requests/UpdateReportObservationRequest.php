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
            'enrollment_id'     => ['sometimes', 'exists:enrollments,id'],
            'period_id'         => ['sometimes', 'exists:periods,id'],
            'teacher_id'        => ['sometimes', 'exists:teachers,id'],
            'course_subject_id' => ['sometimes', 'nullable', 'exists:course_subjects,id'],
            'type'              => ['sometimes', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => ['sometimes', 'string', 'min:5'],
        ];
    }
}
