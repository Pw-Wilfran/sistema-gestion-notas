<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInstitutionRequest extends FormRequest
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
            'name'              => ['required', 'string', 'max:255'],
            'official_name'     => ['nullable', 'string', 'max:255'],
            'slogan'            => ['nullable', 'string', 'max:255'],
            'resolution'        => ['nullable', 'string', 'max:255'],

            'dane_code'         => ['nullable', 'string', 'max:50', 'unique:institutions,dane_code'],
            'icfes_code'        => ['nullable', 'string', 'max:50'],
            'nit'               => ['nullable', 'string', 'max:50', 'unique:institutions,nit'],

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
            'name.string'              => 'El nombre debe ser una cadena de texto.',
            'name.max'                 => 'El nombre no puede tener más de 255 caracteres.',

            'official_name.string'     => 'El nombre oficial debe ser una cadena de texto.',
            'official_name.max'        => 'El nombre oficial no puede tener más de 255 caracteres.',

            'slogan.string'            => 'El eslogan debe ser una cadena de texto.',
            'slogan.max'               => 'El eslogan no puede tener más de 255 caracteres.',

            'resolution.string'        => 'La resolución debe ser una cadena de texto.',
            'resolution.max'           => 'La resolución no puede tener más de 255 caracteres.',

            'dane_code.string'         => 'El código DANE debe ser texto.',
            'dane_code.max'            => 'El código DANE no puede tener más de 50 caracteres.',
            'dane_code.unique'         => 'Ya existe una institución con ese código DANE.',

            'icfes_code.string'        => 'El código ICFES debe ser texto.',
            'icfes_code.max'           => 'El código ICFES no puede tener más de 50 caracteres.',

            'nit.string'               => 'El NIT debe ser texto.',
            'nit.max'                  => 'El NIT no puede tener más de 50 caracteres.',
            'nit.unique'               => 'Ya existe una institución con ese NIT.',

            'department.string'        => 'El departamento debe ser texto.',
            'department.max'           => 'El departamento no puede tener más de 100 caracteres.',

            'city.string'              => 'La ciudad debe ser texto.',
            'city.max'                 => 'La ciudad no puede tener más de 100 caracteres.',

            'district.string'          => 'El barrio o distrito debe ser texto.',
            'district.max'             => 'El barrio o distrito no puede tener más de 100 caracteres.',

            'address.string'           => 'La dirección debe ser texto.',
            'address.max'              => 'La dirección no puede tener más de 255 caracteres.',

            'phone.string'             => 'El teléfono debe ser texto.',
            'phone.max'                => 'El teléfono no puede tener más de 20 caracteres.',
            'phone.regex'              => 'El teléfono no tiene un formato válido.',

            'email.email'              => 'El correo electrónico no es válido.',
            'email.max'                => 'El correo electrónico no puede tener más de 255 caracteres.',

            'website.url'              => 'El sitio web debe ser una URL válida.',
            'website.max'              => 'El sitio web no puede tener más de 255 caracteres.',

            'logo.image'               => 'El logo debe ser una imagen.',
            'logo.mimes'               => 'El logo debe ser un archivo de tipo: jpg, jpeg, png, webp.',
            'logo.max'                 => 'El logo no debe pesar más de 10MB.',

            'logo_public_id.string'    => 'El ID público del logo debe ser texto.',
            'logo_public_id.max'       => 'El ID público del logo no puede tener más de 255 caracteres.',

            'rector_name.string'       => 'El nombre del rector debe ser texto.',
            'rector_name.max'          => 'El nombre del rector no puede tener más de 255 caracteres.',

            'report_header.string'     => 'El encabezado del reporte debe ser texto.',
            'report_footer.string'     => 'El pie de página del reporte debe ser texto.',

            'primary_color.regex'      => 'El color principal debe tener un formato HEX válido (ej. #FFFFFF o #FFF).',
            'secondary_color.regex'    => 'El color secundario debe tener un formato HEX válido (ej. #FFFFFF o #FFF).',

            'is_active.boolean'        => 'El estado debe ser verdadero o falso.',
        ];
    }
}
