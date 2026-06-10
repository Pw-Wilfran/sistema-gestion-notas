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


        $id = $this->route('institution')?->id ?? $this->route('institution');

        return [
            'name'              => ['sometimes', 'string', 'max:255'],
            'slogan'            => ['nullable', 'string', 'max:255'],
            'resolution'        => ['nullable', 'string', 'max:255'],

            'dane_code'         => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('institutions', 'dane_code')->ignore($id),
            ],

            'icfes_code'        => ['nullable', 'string', 'max:50'],

            'nit'               => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('institutions', 'nit')->ignore($id),
            ],

            'department'        => ['nullable', 'string', 'max:100'],
            'city'              => ['nullable', 'string', 'max:100'],
            'district'          => ['nullable', 'string', 'max:100'],
            'address'           => ['nullable', 'string', 'max:255'],

            'phone'             => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9\+\-\s\(\)]{7,20}$/'
            ],

            'email'             => ['nullable', 'email', 'max:255'],
            'website'           => ['nullable', 'url', 'max:255'],

            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            
            'logo_public_id'    => ['nullable', 'string', 'max:255'],

            'rector_name'       => ['nullable', 'string', 'max:255'],

            'report_header'     => ['nullable', 'string'],
            'report_footer'     => ['nullable', 'string'],

            'primary_color'     => [
                'nullable',
                'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'
            ],

            'secondary_color'   => [
                'nullable',
                'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'
            ],

            'is_active'         => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'El nombre de la institución es obligatorio.',

            'dane_code.unique'         => 'Ya existe una institución con ese código DANE.',
            'nit.unique'               => 'Ya existe una institución con ese NIT.',

            'phone.regex'              => 'El teléfono no tiene un formato válido.',

            'email.email'              => 'El correo electrónico no es válido.',

            'website.url'              => 'El sitio web debe ser una URL válida.',
            'logo_url.url'             => 'La URL del logo no es válida.',

            'primary_color.regex'      => 'El color principal debe tener un formato HEX válido.',
            'secondary_color.regex'    => 'El color secundario debe tener un formato HEX válido.',
        ];
    }
}
