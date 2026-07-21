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
        $teacher = $this->route('teacher');
        $teacherId = $teacher?->id ?? $teacher;
        $userId = $teacher?->user_id ?? \App\Models\Teacher::find($teacherId)?->user_id;

        return [
            // Datos del usuario base
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name'  => ['sometimes', 'required', 'string', 'max:100'],
            'email'      => [
                'sometimes',
                'required',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'username'   => [
                'sometimes',
                'required',
                'string',
                'max:80',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($userId)
            ],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],

            // Datos del docente
            'document'   => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('teachers', 'document')->ignore($teacherId)
            ],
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
