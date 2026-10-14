<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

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
            'date'          => ['required', 'date', 'before_or_equal:' . now('America/Bogota')->toDateString()],
            'students'      => ['required', 'array', 'min:1'],
            'students.*.enrollment_id' => ['required', 'exists:enrollments,id'],
            'students.*.status'        => ['required', new Enum(AttendanceStatus::class)],
            'students.*.observation'   => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'No se puede registrar asistencia para una fecha futura.',
        ];
    }
}
