<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseSubjectRequest extends FormRequest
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
            'course_id'     => ['required', 'integer', 'exists:courses,id'],
            'subject_id'    => ['required', 'integer', 'exists:subjects,id'],
            'weekly_hours'  => ['required', 'integer', 'min:1'],
            'annual_hours'  => ['required', 'integer', 'min:1'],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:10'],
            'is_required'   => ['boolean'],
            'is_active'     => ['boolean'],
        ];
    }
}
