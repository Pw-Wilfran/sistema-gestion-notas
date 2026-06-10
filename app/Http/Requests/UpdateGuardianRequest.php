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
        $guardianId = $guardian instanceof Guardian ? $guardian->id : $guardian;
        $userId = $guardian instanceof Guardian ? $guardian->user_id : Guardian::find($guardianId)->user_id;

        return [

            // USER
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'unique:users,email,' . $guardian->user_id
            ],
            'username' => [
                'required',
                'string',
                'max:50',
                'unique:users,username,' . $guardian->user_id
            ],
            'password' => ['nullable', 'string', 'min:8'],

            // GUARDIAN
            'document' => [
                'required',
                'string',
                'max:20',
                'unique:guardians,document,' . $guardian->id
            ],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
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
            'document.required'   => 'El documento es obligatorio.',
            'document.unique'     => 'Ya existe un tutor con ese documento.',
            'relationship.required' => 'La relación es obligatoria.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }

}
