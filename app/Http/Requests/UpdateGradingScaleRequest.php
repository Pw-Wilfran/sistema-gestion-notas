<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingScaleRequest extends FormRequest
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

        return [
            'grading_system_id' => [
                'sometimes',
                'integer',
                Rule::exists('grading_systems', 'id')->where('institution_id', $user->institution_id)
            ],
            'name' => [
                'sometimes',
                'string',
                'max:100'
            ],
            'abbreviation' => [
                'sometimes',
                'nullable',
                'string',
                'max:10'
            ],
            'min_score' => [
                'sometimes',
                'numeric',
                'min:0'
            ],
            'max_score' => [
                'sometimes',
                'numeric',
                'gt:min_score'
            ],
            'numeric_equivalent' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0'
            ],
            'is_passing' => [
                'sometimes',
                'boolean'
            ],
        ];
    }
}
