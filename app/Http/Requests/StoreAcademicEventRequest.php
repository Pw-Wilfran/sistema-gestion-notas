<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     *
     * NOTA: academic_year_id viene de la ruta ({academic_year}).
     *       created_by lo asigna el backend desde Auth::id().
     *       is_active se inicializa en true por defecto.
     */
    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'type'        => ['required', Rule::in(['HOLIDAY', 'EXAM', 'MEETING', 'REPORT_DELIVERY', 'RECOVERY', 'GENERAL'])],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'      => 'El título del evento es obligatorio.',
            'title.max'           => 'El título no puede superar 150 caracteres.',
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'type.required'       => 'El tipo de evento es obligatorio.',
            'type.in'             => 'El tipo de evento no es válido.',
        ];
    }
}
