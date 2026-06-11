<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateFinalResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'section_id' => $this->route('section'),
            'academic_year_id' => $this->route('academic_year'),
        ]);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'section_id'       => ['nullable', 'exists:sections,id'],
            'enrollment_id'    => ['nullable', 'exists:enrollments,id'],
        ];
    }
}
