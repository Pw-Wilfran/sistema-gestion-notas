<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['sometimes', 'exists:enrollments,id'],
            'assignment_id' => ['sometimes', 'exists:academic_assignments,id'],
            'period_id'     => ['sometimes', 'exists:periods,id'],
            'date'          => ['sometimes', 'date', 'before_or_equal:today'],
            'status'        => ['sometimes', Rule::in(['PRESENT', 'ABSENT', 'LATE', 'JUSTIFIED'])],
            'observation'   => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
