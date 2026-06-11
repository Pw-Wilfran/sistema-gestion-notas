<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recovery_score'  => ['sometimes', 'required', 'numeric', 'min:0'],
            'recovery_date'   => ['sometimes', 'nullable', 'date'],
            'activities_done' => ['sometimes', 'nullable', 'string'],
            'achievements'    => ['sometimes', 'nullable', 'string'],
            'observations'    => ['sometimes', 'nullable', 'string'],
        ];
    }
}
