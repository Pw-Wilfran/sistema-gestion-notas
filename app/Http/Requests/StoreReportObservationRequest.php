<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id'     => ['required', 'exists:enrollments,id'],
            'period_id'         => ['required', 'exists:periods,id'],
            'teacher_id'        => ['required', 'exists:teachers,id'],
            'course_subject_id' => ['nullable', 'exists:course_subjects,id'],
            'type'              => ['required', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => ['required', 'string', 'min:5'],
        ];
    }
}
