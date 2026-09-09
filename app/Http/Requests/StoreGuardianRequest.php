<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) ($this->user() && $this->user()->can('create', \App\Models\Guardian::class));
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
            // USER
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->where('institution_id', $user->institution_id)],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->where('institution_id', $user->institution_id)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

            // GUARDIAN
            'document' => ['required', 'string', 'max:20', Rule::unique('guardians', 'document')->where('institution_id', $user->institution_id)],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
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
            'document.unique'     => 'Ya existe un tutor con ese documento.',
            'relationship.required' => 'La relación es obligatoria.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }
}
