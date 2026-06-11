<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateFinalSubjectResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Merge route parameters into the request
        $this->merge([
            'section_id' => $this->route('section'),
            'academic_year_id' => $this->route('academic_year'),
        ]);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'enrollment_id'    => ['nullable', 'exists:enrollments,id'],
            'section_id'       => ['nullable', 'exists:sections,id'],
        ];
    }
}
