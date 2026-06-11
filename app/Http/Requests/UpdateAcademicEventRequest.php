<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicEventRequest extends FormRequest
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
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'title'            => ['sometimes', 'string', 'max:200'],
            'description'      => ['sometimes', 'nullable', 'string'],
            'start_date'       => ['sometimes', 'date'],
            'end_date'         => ['sometimes', 'date', 'after_or_equal:start_date'],
            'type'             => ['sometimes', Rule::in(['HOLIDAY','EXAM','MEETING','REPORT_DELIVERY','RECOVERY','GENERAL'])],
            'created_by'       => ['sometimes', 'integer', 'exists:users,id'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
