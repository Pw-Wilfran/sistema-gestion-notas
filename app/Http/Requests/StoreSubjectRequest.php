<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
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
        /** @var \App\Models\User $user */
        $user = $this->user();

        return [
            'area_id'     => ['required', 'integer', Rule::exists('areas', 'id')->where('institution_id', $user->institution_id)],
            'name'        => ['required', 'string', 'max:120'],
            'code'        => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->where('institution_id', $user->institution_id)],
            'description' => ['nullable', 'string', 'max:255'],
            'course_type' => ['nullable', 'string', 'max:60'],
            'is_active'   => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.required' => 'El área es obligatoria.',
            'area_id.exists'   => 'El área seleccionada no existe.',
            'name.required'    => 'El nombre de la materia es obligatorio.',
            'code.required'    => 'El código de la materia es obligatorio.',
            'code.unique'      => 'Ya existe una materia con ese código.',
        ];
    }
}
