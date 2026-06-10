<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodRequest extends FormRequest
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
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name'             => ['required', 'string', 'max:100'],
            'number'           => ['required', 'integer', 'min:1'],
            'percentage'       => ['required', 'numeric', 'min:0', 'max:100'],
            'start_date'       => ['required', 'date'],
            'end_date'         => ['required', 'date', 'after:start_date'],
            'status'           => ['required', Rule::in(['ACTIVE', 'INACTIVE', 'CLOSED'])],
            'is_active'        => ['boolean'],
        ];
    }
}
