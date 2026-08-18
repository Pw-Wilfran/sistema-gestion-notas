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
            'official_name'     => ['sometimes', 'nullable', 'string', 'max:255'],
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
