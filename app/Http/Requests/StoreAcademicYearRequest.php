<?php

namespace App\Http\Requests;

use App\Enums\AcademicYearStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicYearRequest extends FormRequest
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
            'grading_system_id' => ['required', 'integer', 'exists:grading_systems,id'],
            'institution_id'    => ['required', 'integer', 'exists:institutions,id'],
            'year'              => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('academic_years', 'year')],
            'is_active'         => ['boolean'],
            'status'            => ['required', Rule::in(AcademicYearStatus::values())],
            'start_date'        => ['required', 'date'],
            'end_date'          => ['required', 'date', 'after:start_date'],
        ];
    }
}
