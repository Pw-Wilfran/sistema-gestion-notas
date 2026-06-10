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
        $teacherId = $teacher instanceof \App\Models\Teacher ? $teacher->id : $teacher;
        $userId = $teacher instanceof \App\Models\Teacher ? $teacher->user_id : \App\Models\Teacher::find($teacherId)?->user_id;
 
        return [
            // Datos del usuario base
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:180',
                             Rule::unique('users', 'email')->ignore($userId)],
            'username'   => ['required', 'string', 'max:80', 'alpha_dash',
                             Rule::unique('users', 'username')->ignore($userId)],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
 
            // Datos del docente
            'document'   => ['required', 'string', 'max:30',
                             Rule::unique('teachers', 'document')->ignore($teacherId)],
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
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'document.required'   => 'El documento es obligatorio.',
            'document.unique'     => 'Ya existe un docente con ese documento.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }
}
