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
        $guardian = $this->route('guardian');
        return (bool) ($guardian && $this->user() && $this->user()->can('update', $guardian));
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
        $guardianId = $this->route('guardian') ? $this->route('guardian')->id : null;
        $userId = $this->route('guardian') ? $this->route('guardian')->user_id : null;

        return [
            // USER
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->where('institution_id', $user->institution_id)->ignore($userId)],
            'username' => ['sometimes', 'string', 'max:50', Rule::unique('users', 'username')->where('institution_id', $user->institution_id)->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],

            // GUARDIAN
            'document' => ['sometimes', 'string', 'max:20', Rule::unique('guardians', 'document')->where('institution_id', $user->institution_id)->ignore($guardianId)],
            'relationship' => ['sometimes', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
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
