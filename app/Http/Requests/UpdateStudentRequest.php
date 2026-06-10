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
        $studentId = $student instanceof Student ? $student->id : $student;
        $userId = $student instanceof Student ? $student->user_id : Student::find($studentId)?->user_id;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:180',
                            Rule::unique('users', 'email')->ignore($userId)],
            'username'   => ['required', 'string', 'max:80', 'alpha_dash',
                            Rule::unique('users', 'username')->ignore($userId)],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
            'document'   => ['required', 'string', 'max:30',
                            Rule::unique('students', 'document')->ignore($studentId)],
            'birth_date' => ['nullable', 'date', 'before:today'],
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
            'document.required'   => 'El documento es obligatorio.',
            'document.unique'     => 'Ya existe un estudiante con ese documento.',
            'birth_date.before'   => 'La fecha de nacimiento debe ser anterior a hoy.',
            'phone.regex'         => 'El teléfono no tiene un formato válido.',
        ];
    }
}
