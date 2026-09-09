<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $institutionId = $this->user()?->institution_id;

        $sectionRule = Rule::exists('sections', 'id');
        if ($institutionId !== null) {
            $sectionRule = $sectionRule->where('institution_id', $institutionId);
        }

        return [
            'section_id'       => ['sometimes', 'integer', $sectionRule],
            'name'             => ['sometimes', 'string', 'max:100'],
            'description'      => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
