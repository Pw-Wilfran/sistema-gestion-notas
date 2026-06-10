<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculatePeriodResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id'     => ['required', 'exists:periods,id'],
            'section_id'    => ['required_without:assignment_id', 'nullable', 'exists:sections,id'],
            'assignment_id' => ['required_without:section_id', 'nullable', 'exists:academic_assignments,id'],
        ];
    }
}
