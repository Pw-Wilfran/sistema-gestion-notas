<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseSubjectRequest extends FormRequest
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
            'course_id'     => ['sometimes', 'integer', 'exists:courses,id'],
            'subject_id'    => ['sometimes', 'integer', 'exists:subjects,id'],
            'weekly_hours'  => ['sometimes', 'integer', 'min:1'],
            'annual_hours'  => ['sometimes', 'integer', 'min:1'],
            'passing_score' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_required'   => ['sometimes', 'boolean'],
            'is_active'     => ['sometimes', 'boolean'],
        ];
    }
}
