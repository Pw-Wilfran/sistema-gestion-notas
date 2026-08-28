<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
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
        /** @var \App\Models\User $user */
        $user = $this->user();

        return [
            // Datos del usuario base
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:180', Rule::unique('users', 'email')->where('institution_id', $user->institution_id)],
            'username'   => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->where('institution_id', $user->institution_id)],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
 
            // Datos del docente
            'document'   => ['required', 'string', 'max:30', Rule::unique('teachers', 'document')->where('institution_id', $user->institution_id)],
            'phone'      => ['nullable', 'string', 'max:20'],
            'is_active'  => ['boolean'],
        ];
    }
 
    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'last_name.required'  => 'El apellido es obligatorio.',
            'email.required'      => 'El correo es obligatorio.',
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.required'   => 'El nombre de usuario es obligatorio.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'password.required'   => 'La contraseña es obligatoria.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'document.required'   => 'El documento de identidad es obligatorio.',
            'document.unique'     => 'Ya existe un docente con ese documento.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }
}
