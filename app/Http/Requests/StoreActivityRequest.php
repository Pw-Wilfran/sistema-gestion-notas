<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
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
        // assignment_id viene de la ruta: /assignments/{assignment}/activities
        $assignmentId = $this->route('assignment')?->id
            ?? $this->input('assignment_id');
 
        return [
            'period_id' => [
                'required',
                'integer',
                Rule::exists('periods', 'id')->where('is_active', true),
            ],
            'name' => [
                'required',
                'string',
                'max:150',
                // Nombre único por asignación + período
                Rule::unique('activities')
                    ->where('assignment_id', $assignmentId)
                    ->where('period_id', $this->input('period_id')),
            ],
            'type' => [
                'required',
                'string',
                'max:60',
            ],
            'percentage' => [
                'required',
                'numeric',
                'min:0.01',
                'max:100',
            ],
            'max_score' => [
                'required',
                'numeric',
                'min:0.01',
                'max:100',
            ],
            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'calculation_type' => [
                'required',
                Rule::in(['AVERAGE', 'SUM', 'PERCENTAGE']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.exists'       => 'El período no existe o está inactivo.',
            'name.unique'            => 'Ya existe una actividad con ese nombre en este período.',
            'type.in'                => 'El tipo de actividad no es válido.',
            'percentage.min'         => 'El porcentaje debe ser mayor a 0.',
            'percentage.max'         => 'El porcentaje no puede superar el 100%.',
            'max_score.min'          => 'La nota máxima debe ser mayor a 0.',
            'due_date.after_or_equal'=> 'La fecha de entrega debe ser hoy o posterior.',
            'calculation_type.in'    => 'El tipo de cálculo no es válido.',
        ];
    }
}
