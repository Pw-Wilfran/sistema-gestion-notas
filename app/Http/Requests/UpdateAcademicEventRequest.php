<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     *
     * NOTA: No se permite cambiar academic_year_id (el evento ya pertenece a un año).
     *       No se expone created_by ni is_active al cliente.
     *       Las restricciones por fecha (no editar eventos pasados) las maneja el controller.
     */
    public function rules(): array
    {
        return [
            'title'       => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'start_date'  => ['sometimes', 'date'],
            'end_date'    => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'type'        => ['sometimes', Rule::in(['HOLIDAY', 'EXAM', 'MEETING', 'REPORT_DELIVERY', 'RECOVERY', 'GENERAL'])],
        ];
    }

    public function messages(): array
    {
        return [
            'title.max'               => 'El título no puede superar 150 caracteres.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'type.in'                 => 'El tipo de evento no es válido.',
        ];
    }
}
