<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemSettingRequest extends FormRequest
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
        $setting = $this->route('system_setting');
        $settingId = $setting?->id ?? $setting;

        return [
            'key'         => [
                'sometimes',
                'string',
                'max:100',
                'regex:/^[a-z0-9_\.]+$/',
                Rule::unique('system_settings', 'key')->ignore($settingId)
            ],
            'value'       => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.unique'   => 'Ya existe una configuración con esa clave.',
            'key.regex'    => 'La clave solo puede contener letras minúsculas, números, guiones bajos y puntos.',
        ];
    }
}
