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
        $section = $this->route('section');
        $academicYear = $this->route('academic_year');

        $this->merge([
            'section_id' => is_object($section) && isset($section->id) ? $section->id : ($this->input('section_id') ?? $section),
            'academic_year_id' => is_object($academicYear) && isset($academicYear->id) ? $academicYear->id : ($this->input('academic_year_id') ?? $academicYear),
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
