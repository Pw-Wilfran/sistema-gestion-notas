<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradingSystemRequest extends FormRequest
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
            'name'           => ['required', 'string', 'max:100', Rule::unique('grading_systems', 'name')->where('institution_id', $user->institution_id)],
            'type'           => ['required', Rule::in(['QUANTITATIVE', 'QUALITATIVE'])],
            'min_value'      => ['required', 'numeric', 'min:0'],
            'max_value'      => ['required', 'numeric', 'gt:min_value'],
            'passing_score'  => [
                'required',
                'numeric',
                'gte:min_value',
                'lte:max_value'
            ],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
            'is_active'      => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'           => 'El nombre del sistema es obligatorio.',
            'name.unique'             => 'Ya existe un sistema de calificación con ese nombre.',
            'type.required'           => 'El tipo de sistema es obligatorio.',
            'type.in'                 => 'El tipo debe ser QUANTITATIVE o QUALITATIVE.',
            'max_value.gt'            => 'El valor máximo debe ser mayor al mínimo.',
            'passing_score.gte'       => 'La nota aprobatoria no puede ser menor al valor mínimo.',
            'passing_score.lte'       => 'La nota aprobatoria no puede superar el valor máximo.',
            'decimal_places.required' => 'Los decimales son obligatorios.',
        ];
    }
}
