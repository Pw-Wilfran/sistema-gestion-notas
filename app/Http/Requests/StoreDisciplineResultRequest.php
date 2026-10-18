<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisciplineResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'score' => ['required', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'score.required' => 'La calificación de disciplina es obligatoria.',
            'score.numeric'  => 'La calificación de disciplina debe ser un valor numérico.',
        ];
    }
}
