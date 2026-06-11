<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRotationGroupRequest extends FormRequest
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
            'section_id'       => ['sometimes', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'name'             => ['sometimes', 'string', 'max:100'],
            'description'      => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
