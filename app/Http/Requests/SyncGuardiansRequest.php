<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rule;
use App\Models\Student;

class SyncGuardiansRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $student = $this->route('student');
        return (bool) ($student && $this->user() && $this->user()->can('syncGuardians', $student));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $institutionId = $student instanceof Student ? $student->institution_id : null;
        if (!$institutionId && is_numeric($student)) {
            $institutionId = Student::withoutGlobalScopes()->where('id', $student)->value('institution_id');
        }
        if (!$institutionId) {
            $institutionId = $this->user()?->institution_id;
        }

        $guardianRule = Rule::exists('guardians', 'id');
        if ($institutionId) {
            $guardianRule->where('institution_id', $institutionId);
        }

        return [
            'guardians'              => ['required', 'array', 'min:1'],
            'guardians.*.id'         => ['required', 'integer', $guardianRule],
            'guardians.*.is_primary' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'guardians.required'          => 'Debe enviar al menos un acudiente.',
            'guardians.*.id.required'     => 'El id del acudiente es obligatorio.',
            'guardians.*.id.exists'       => 'Uno o más acudientes no existen o no pertenecen a la institución del estudiante.',
        ];
    }
}
