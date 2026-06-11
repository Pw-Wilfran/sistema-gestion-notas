<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id'       => ['sometimes', 'integer', 'exists:students,id'],
            'section_id'       => ['sometimes', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'status'           => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE', 'CLOSED'])],
            'enrollment_date'  => ['sometimes', 'date'],
            'list_number'      => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
