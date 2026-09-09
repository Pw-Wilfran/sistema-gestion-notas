<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $student = $this->route('student');
        return (bool) ($student && $this->user() && $this->user()->can('update', $student));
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
        $studentId = $this->route('student') ? $this->route('student')->id : null;
        // Obtenemos el user_id asociado al estudiante para ignorarlo en la tabla users
        $userId = $this->route('student') ? $this->route('student')->user_id : null;

        return [
            // Datos del usuario base
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name'  => ['sometimes', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:180', Rule::unique('users', 'email')->where('institution_id', $user->institution_id)->ignore($userId)],
            'username'   => ['sometimes', 'string', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->where('institution_id', $user->institution_id)->ignore($userId)],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
 
            // Datos del estudiante
            'document'   => ['sometimes', 'string', 'max:30', Rule::unique('students', 'document')->where('institution_id', $user->institution_id)->ignore($studentId)],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'address'    => ['nullable', 'string', 'max:255'],
            'is_active'  => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'document.unique'     => 'Ya existe un estudiante con ese documento.',
            'birth_date.before'   => 'La fecha de nacimiento debe ser anterior a hoy.',
        ];
    }
}
