<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkGradeRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'graded_by'              => ['nullable', 'exists:users,id'],
            'grades'                 => ['required', 'array', 'min:1'],
            'grades.*.enrollment_id' => ['required', 'exists:enrollments,id'],
            'grades.*.value'         => ['required', 'numeric', 'min:0'],
        ];
    }
}
