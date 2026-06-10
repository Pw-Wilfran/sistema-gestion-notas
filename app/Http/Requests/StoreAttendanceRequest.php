<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'exists:enrollments,id'],
            'assignment_id' => ['required', 'exists:academic_assignments,id'],
            'period_id'     => ['required', 'exists:periods,id'],
            'date'          => ['required', 'date', 'before_or_equal:today'],
            'status'        => ['required', Rule::in(['PRESENT', 'ABSENT', 'LATE', 'JUSTIFIED'])],
            'observation'   => ['nullable', 'string', 'max:255'],
        ];
    }
}
