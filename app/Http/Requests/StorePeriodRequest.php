<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     *
     * NOTA: academic_year_id viene de la ruta ({academic_year}).
     *       status e is_active los asigna el backend automáticamente.
     *       Las validaciones cruzadas (suma %, fechas, unicidad) las maneja PeriodService.
     */
    public function rules(): array
    {
        return [
            'number'     => ['required', 'integer', 'min:1', 'max:99'],
            'name'       => ['required', 'string', 'max:100'],
            'percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after:start_date'],
        ];
    }

    /**
     * Mensajes de error personalizados.
     */
    public function messages(): array
    {
        return [
            'number.required'     => 'El número de período es obligatorio.',
            'number.min'          => 'El número de período debe ser al menos 1.',
            'name.required'       => 'El nombre del período es obligatorio.',
            'percentage.required' => 'El porcentaje es obligatorio.',
            'percentage.min'      => 'El porcentaje debe ser mayor que 0.',
            'percentage.max'      => 'El porcentaje no puede superar 100.',
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.required'   => 'La fecha de fin es obligatoria.',
            'end_date.after'      => 'La fecha de fin debe ser posterior a la fecha de inicio.',
        ];
    }
}
