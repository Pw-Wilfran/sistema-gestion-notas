<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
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
        $activity   = $this->route('activity');
        $periodId   = $this->input('period_id', $activity?->period_id);

        return [
            'name' => [
                'sometimes',
                'string',
                'max:150',
                Rule::unique('activities')
                    ->ignore($activity?->id)
                    ->where('assignment_id', $activity?->assignment_id)
                    ->where('period_id', $periodId),
            ],
            'type' => [
                'sometimes',
                'string',
                'max:60',
            ],
            'percentage' => [
                'sometimes',
                'numeric',
                'min:0.01',
                'max:100',
            ],
            'max_score' => [
                'sometimes',
                'numeric',
                'min:0.01',
                'max:100',
            ],
            'due_date' => [
                'sometimes',
                'nullable',
                'date',
            ],
            'calculation_type' => [
                'sometimes',
                Rule::in(['AVERAGE', 'SUM', 'PERCENTAGE']),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique'    => 'Ya existe una actividad con ese nombre en este período.',
            'type.in'        => 'El tipo de actividad no es válido.',
            'percentage.min' => 'El porcentaje debe ser mayor a 0.',
            'percentage.max' => 'El porcentaje no puede superar el 100%.',
        ];
    }
}
