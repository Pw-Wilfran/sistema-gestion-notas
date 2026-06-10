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
        return [
            'name'           => ['required', 'string', 'max:100',
                                Rule::unique('grading_systems', 'name')
                                        ->ignore($this->route('grading_system'), 'id_grading_system')],
            'type'           => ['required', Rule::in(['QUANTITATIVE', 'QUALITATIVE'])],
            'min_value'      => ['required', 'numeric', 'min:0'],
            'max_value'      => ['required', 'numeric', 'gt:min_value'],
            'passing_score'  => ['required', 'numeric', 'gte:min_value', 'lte:max_value'],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
            'is_active'      => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'El nombre del sistema es obligatorio.',
            'name.unique'       => 'Ya existe un sistema con ese nombre.',
            'type.in'           => 'El tipo debe ser QUANTITATIVE o QUALITATIVE.',
            'max_value.gt'      => 'El valor máximo debe ser mayor al mínimo.',
            'passing_score.gte' => 'La nota aprobatoria no puede ser menor al valor mínimo.',
            'passing_score.lte' => 'La nota aprobatoria no puede superar el valor máximo.',
        ];
    }
}
