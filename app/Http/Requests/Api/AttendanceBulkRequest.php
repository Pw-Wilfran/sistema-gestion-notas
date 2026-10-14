<?php

namespace App\Http\Requests\Api;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceBulkRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:' . now('America/Bogota')->toDateString()],
            'period_id' => ['required', 'integer'], // It will be verified by the service for performance instead of 'exists:periods,id' in the DB for the current tenant.
            'attendances' => ['required', 'array', 'min:1', 'max:100'],
            
            // Evita estudiantes duplicados en el payload
            'attendances.*.enrollment_id' => [
                'required', 
                'integer',
                'distinct'
            ],
            
            'attendances.*.status' => [
                'nullable',
                Rule::in(array_column(AttendanceStatus::cases(), 'value'))
            ],
            
            'attendances.*.observation' => ['nullable', 'string', 'max:255'],
        ];
    }
    
    public function messages()
    {
        return [
            'date.before_or_equal' => 'No se puede registrar asistencia para una fecha futura.',
            'attendances.*.enrollment_id.distinct' => 'El estudiante con ID :input aparece duplicado en la petición.',
        ];
    }
}
