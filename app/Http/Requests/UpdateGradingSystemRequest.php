<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingSystemRequest extends FormRequest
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
        /** @var \App\Models\User $user */
        $user = $this->user();

        $system = $this->route('grading_system');
        $systemId = $system?->id ?? $system;

        return [
            'name' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('grading_systems', 'name')->where('institution_id', $user->institution_id)->ignore($systemId)
            ],
            'type' => [
                'sometimes',
                Rule::in(['QUANTITATIVE', 'QUALITATIVE'])
            ],
            'min_value' => [
                'sometimes',
                'numeric',
                'min:0'
            ],
            'max_value' => [
                'sometimes',
                'numeric',
                'gt:min_value'
            ],
            'passing_score' => [
                'sometimes',
                'numeric',
                'gte:min_value',
                'lte:max_value'
            ],
            'decimal_places' => [
                'sometimes',
                'integer',
                'min:0',
                'max:4'
            ],
            'is_active' => [
                'sometimes',
                'boolean'
            ],
        ];
    }
}
