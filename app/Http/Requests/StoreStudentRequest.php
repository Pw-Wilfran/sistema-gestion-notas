<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;


class StoreStudentRequest extends FormRequest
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
            // Datos del usuario base
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:180', 'unique:users,email'],
            'username'   => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
 
            // Datos del estudiante
            'document'   => ['required', 'string', 'max:30', 'unique:students,document'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'address'    => ['nullable', 'string', 'max:255'],
            'is_active'  => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'last_name.required'  => 'El apellido es obligatorio.',
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.required'   => 'El nombre de usuario es obligatorio.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'document.required'   => 'El documento de identidad es obligatorio.',
            'document.unique'     => 'Ya existe un estudiante con ese documento.',
            'birth_date.before'   => 'La fecha de nacimiento debe ser anterior a hoy.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        Log::error('Validation failed for StoreUserRequest', [
            'errors' => $validator->errors()->toArray(),
            'input' => $this->all()
        ]);
        throw new HttpResponseException(response()->json([
            'message' => 'Error de validación',
            'errors' => $validator->errors()
        ], 422));
    }
}
