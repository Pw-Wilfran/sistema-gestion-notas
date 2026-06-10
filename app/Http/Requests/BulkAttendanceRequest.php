<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assignment_id' => ['required', 'exists:academic_assignments,id'],
            'period_id'     => ['required', 'exists:periods,id'],
            'date'          => ['required', 'date', 'before_or_equal:today'],
            'attendances'   => ['required', 'array', 'min:1'],
            'attendances.*.enrollment_id' => ['required', 'exists:enrollments,id'],
            'attendances.*.status'        => ['required', Rule::in(['PRESENT', 'ABSENT', 'LATE', 'JUSTIFIED'])],
            'attendances.*.observation'   => ['nullable', 'string', 'max:255'],
        ];
    }
}
