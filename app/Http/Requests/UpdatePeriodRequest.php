<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePeriodRequest extends FormRequest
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
            'name'             => ['sometimes', 'string', 'max:100'],
            'number'           => ['sometimes', 'integer', 'min:1'],
            'percentage'       => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'start_date'       => ['sometimes', 'date'],
            'end_date'         => ['sometimes', 'date', 'after:start_date'],
            'status'           => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE', 'CLOSED'])],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
