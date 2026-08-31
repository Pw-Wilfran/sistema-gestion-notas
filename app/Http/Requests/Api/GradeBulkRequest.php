<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradeBulkRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'grades' => ['required', 'array', 'min:1', 'max:100'],
            
            // Check for duplicates within the payload
            'grades.*.enrollment_id' => [
                'required', 
                'integer',
                'distinct'
            ],
            
            'grades.*.value' => [
                'required',
                'numeric',
                'min:0' // Adjust max/min according to GradingScale/GradingSystem if needed
            ],
        ];
    }
    
    public function messages()
    {
        return [
            'grades.*.enrollment_id.distinct' => 'El estudiante con ID :input aparece duplicado en la petición.',
        ];
    }
}
