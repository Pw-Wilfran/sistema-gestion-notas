<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstitutionRequest extends FormRequest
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
        $institution = $this->route('institution');
        $id = $institution?->id ?? $institution;

        return [
            'name'              => ['sometimes', 'string', 'max:255'],
            'slogan'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'resolution'        => ['sometimes', 'nullable', 'string', 'max:255'],
            'dane_code'         => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('institutions', 'dane_code')->ignore($id),
            ],
            'icfes_code'        => ['sometimes', 'nullable', 'string', 'max:50'],
            'nit'               => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('institutions', 'nit')->ignore($id),
            ],
            'department'        => ['sometimes', 'nullable', 'string', 'max:100'],
            'city'              => ['sometimes', 'nullable', 'string', 'max:100'],
            'district'          => ['sometimes', 'nullable', 'string', 'max:100'],
            'address'           => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone'             => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9\+\-\s\(\)]{7,20}$/'
            ],
            'email'             => ['sometimes', 'nullable', 'email', 'max:255'],
            'website'           => ['sometimes', 'nullable', 'url', 'max:255'],
            'logo'              => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'logo_public_id'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'rector_name'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'report_header'     => ['sometimes', 'nullable', 'string'],
            'report_footer'     => ['sometimes', 'nullable', 'string'],
            'primary_color'     => [
                'sometimes',
                'nullable',
                'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'
            ],
            'secondary_color'   => [
                'sometimes',
                'nullable',
                'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'
            ],
            'is_active'         => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'dane_code.unique'         => 'Ya existe una institución con ese código DANE.',
            'nit.unique'               => 'Ya existe una institución con ese NIT.',
            'phone.regex'              => 'El teléfono no tiene un formato válido.',
            'email.email'              => 'El correo electrónico no es válido.',
            'website.url'              => 'El sitio web debe ser una URL válida.',
            'primary_color.regex'      => 'El color principal debe tener un formato HEX válido.',
            'secondary_color.regex'    => 'El color secundario debe tener un formato HEX válido.',
        ];
    }
}
