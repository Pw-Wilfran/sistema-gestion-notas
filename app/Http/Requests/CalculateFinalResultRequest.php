<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateFinalResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'section_id'       => ['nullable', 'exists:sections,id'],
            'enrollment_id'    => ['nullable', 'exists:enrollments,id'],
        ];
    }
}
