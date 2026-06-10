<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id'     => ['required', 'exists:enrollments,id'],
            'course_subject_id' => ['required', 'exists:course_subjects,id'],
            'period_id'         => ['required', 'exists:periods,id'],
            'teacher_id'        => ['required', 'exists:teachers,id'],
            'recovery_score'    => ['required', 'numeric', 'min:0'],
            'recovery_date'     => ['nullable', 'date'],
            'activities_done'   => ['nullable', 'string'],
            'achievements'      => ['nullable', 'string'],
            'observations'      => ['nullable', 'string'],
            'attempt_number'    => ['nullable', 'integer', 'min:1'],
        ];
    }
}
