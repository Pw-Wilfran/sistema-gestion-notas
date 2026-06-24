<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Guardian;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends FormRequest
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
        $guardian = $this->route('guardian');
        $guardianId = $guardian?->id ?? $guardian;
        $userId = $guardian?->user_id ?? Guardian::find($guardianId)?->user_id;

        return [
            // USER
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'username' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($userId)
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],

            // GUARDIAN
            'document' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('guardians', 'document')->ignore($guardianId)
            ],
            'relationship' => ['sometimes', 'string', 'max:50'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'        => 'Ya existe un usuario con ese correo.',
            'username.unique'     => 'Ese nombre de usuario ya está en uso.',
            'document.unique'     => 'Ya existe un tutor con ese documento.',
            'password.min'        => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'  => 'Las contraseñas no coinciden.',
        ];
    }

}
