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
            'recovery_score'  => ['required', 'numeric', 'min:0'],
            'recovery_date'   => ['nullable', 'date'],
            'activities_done' => ['nullable', 'string'],
            'achievements'    => ['nullable', 'string'],
            'observations'    => ['nullable', 'string'],
        ];
    }
}
