<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClosePeriodRequest extends FormRequest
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
     * NOTA: El period_id viene de la ruta: POST /periods/{period}/close
     *       Ya no se recibe en el body. Solo se acepta observations (opcional).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'observations' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }
}
