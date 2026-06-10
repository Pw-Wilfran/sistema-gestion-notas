<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SyncGuardiansRequest extends FormRequest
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
        return [
            'guardians'              => ['required', 'array', 'min:1'],
            'guardians.*.id'         => ['required', 'integer', 'exists:guardians,id'],
            'guardians.*.is_primary' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'guardians.required'          => 'Debe enviar al menos un acudiente.',
            'guardians.*.id.required'     => 'El id del acudiente es obligatorio.',
            'guardians.*.id.exists'       => 'Uno o más acudientes no existen.',
        ];
    }
}
