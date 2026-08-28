<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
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
        $teacherId = $this->route('teacher') ? $this->route('teacher')->id : null;
        $userId = $this->route('teacher') ? $this->route('teacher')->user_id : null;

        return [
            // Datos del usuario base
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name'  => ['sometimes', 'string', 'max:100'],
            'email'      => ['sometimes', 'email', 'max:180', Rule::unique('users', 'email')->where('institution_id', $user->institution_id)->ignore($userId)],
            'username'   => ['sometimes', 'string', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->where('institution_id', $user->institution_id)->ignore($userId)],
            'password'   => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],

            // Datos del docente
            'document'   => ['sometimes', 'string', 'max:30', Rule::unique('teachers', 'document')->where('institution_id', $user->institution_id)->ignore($teacherId)],
            'phone'      => ['nullable', 'string', 'max:20'],
            'is_active'  => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'      => 'El correo electrónico es obligatorio.',
            'email.email'         => 'El correo electrónico no es válido.',
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'document.unique'     => 'Ya existe un docente con ese documento.',
        ];
    }
}
