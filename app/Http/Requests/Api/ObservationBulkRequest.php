<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ObservationBulkRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'period_id' => ['required', 'integer'],
            'observations' => ['required', 'array', 'min:1', 'max:100'],
            
            'observations.*.enrollment_id' => [
                'required', 
                'integer',
                'distinct'
            ],
            
            'observations.*.type' => ['nullable', 'string', 'max:50'], // Depende de cómo tipifiquen
            'observations.*.observation' => ['required', 'string', 'max:1000'],
        ];
    }
    
    public function messages()
    {
        return [
            'observations.*.enrollment_id.distinct' => 'El estudiante con ID :input aparece duplicado en la petición.',
        ];
    }
}
