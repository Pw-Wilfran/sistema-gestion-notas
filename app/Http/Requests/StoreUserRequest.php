<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert single role_id to array
        if ($this->has('role_ids') && !is_array($this->input('role_ids'))) {
            $this->merge([
                'role_ids' => [$this->input('role_ids')]
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:180', 'unique:users,email'],
            'username'   => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'is_active'  => ['boolean'],
            'role_ids'   => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'last_name.required'  => 'El apellido es obligatorio.',
            'email.required'      => 'El correo electrónico es obligatorio.',
            'email.email'         => 'El correo electrónico no es válido.',
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.required'   => 'El nombre de usuario es obligatorio.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'password.required'   => 'La contraseña es obligatoria.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
            'role_ids.required'   => 'Debe asignar al menos un rol.',
            'role_ids.min'        => 'Debe asignar al menos un rol.',
            'role_ids.array'      => 'Los roles deben ser un arreglo.',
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
