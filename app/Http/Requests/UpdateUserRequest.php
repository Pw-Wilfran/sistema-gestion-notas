<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;

class UpdateUserRequest extends FormRequest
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
        $user = $this->route('user');
        $userId = $user?->id ?? $user;

        // Check if user is a student
        $isStudent = $user && $user->student()->exists();

        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name'  => ['sometimes', 'string', 'max:100'],
            'email'      => $isStudent 
                ? ['sometimes', 'nullable', 'email', 'max:180', Rule::unique('users', 'email')->ignore($userId)]
                : ['sometimes', 'required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($userId)],
            'username'   => ['sometimes', 'string', 'max:80', 'alpha_dash',
                                Rule::unique('users', 'username')->ignore($userId)],
            'password'   => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'is_active'  => ['sometimes', 'boolean'],
            'role_ids'   => ['sometimes', 'nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email'         => 'El correo electrónico no es válido.',
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guiones bajos.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        Log::error('Validation failed for UpdateUserRequest', [
            'errors' => $validator->errors()->toArray(),
            'input' => $this->all()
        ]);
        throw new HttpResponseException(response()->json([
            'message' => 'Error de validación',
            'errors' => $validator->errors()
        ], 422));
    }
}
