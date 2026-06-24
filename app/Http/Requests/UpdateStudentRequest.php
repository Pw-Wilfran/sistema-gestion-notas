<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Student;

class UpdateStudentRequest extends FormRequest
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
        $student = $this->route('student');
        $studentId = $student?->id ?? $student;
        $userId = $student?->user_id ?? Student::find($studentId)?->user_id;

        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name'  => ['sometimes', 'string', 'max:100'],
            'email'      => ['sometimes', 'nullable', 'email', 'max:180',
                                Rule::unique('users', 'email')->ignore($userId)],
            'username'   => ['sometimes', 'string', 'max:80', 'alpha_dash',
                                Rule::unique('users', 'username')->ignore($userId)],
            'password'   => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'document'   => ['sometimes', 'string', 'max:30',
                                Rule::unique('students', 'document')->ignore($studentId)],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before:today'],
            'phone'      => ['sometimes', 'nullable', 'string', 'max:20'],
            'address'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active'  => ['sometimes', 'boolean'],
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
