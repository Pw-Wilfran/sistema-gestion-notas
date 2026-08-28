<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradingScaleRequest extends FormRequest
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
            'grading_system_id'  => ['required', 'integer', Rule::exists('grading_systems', 'id')->where('institution_id', $user->institution_id)],
            'name'               => ['required', 'string', 'max:100'],
            'abbreviation'       => ['nullable', 'string', 'max:10'],
            'min_score'          => ['required', 'numeric', 'min:0'],
            'max_score'          => ['required', 'numeric', 'gt:min_score'],
            'numeric_equivalent' => ['nullable', 'numeric', 'min:0'],
            'is_passing'         => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'grading_system_id.required' => 'El sistema de calificación es obligatorio.',
            'grading_system_id.exists'   => 'El sistema de calificación no existe.',
            'name.required'              => 'El nombre de la escala es obligatorio.',
            'min_score.required'         => 'El puntaje mínimo es obligatorio.',
            'max_score.required'         => 'El puntaje máximo es obligatorio.',
            'max_score.gt'               => 'El puntaje máximo debe ser mayor al mínimo.',
        ];
    }
}
