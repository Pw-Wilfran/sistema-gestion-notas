<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     *
     * NOTA: Solo se aceptan estos 4 campos desde Angular.
     *       Las restricciones por estado (ACTIVE/CLOSED) las maneja PeriodService::update().
     *       Nunca se acepta: academic_year_id, status, is_active, number.
     */
    public function rules(): array
    {
        return [
            'name'       => ['sometimes', 'string', 'max:100'],
            'percentage' => ['sometimes', 'numeric', 'min:0.01', 'max:100'],
            'start_date' => ['sometimes', 'date'],
            'end_date'   => ['sometimes', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * Mensajes de error personalizados.
     */
    public function messages(): array
    {
        return [
            'name.max'              => 'El nombre no puede superar 100 caracteres.',
            'percentage.min'        => 'El porcentaje debe ser mayor que 0.',
            'percentage.max'        => 'El porcentaje no puede superar 100.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
