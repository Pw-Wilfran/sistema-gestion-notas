<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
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

        $subject = $this->route('subject');
        $subjectId = $subject?->id ?? $subject;

        return [
            'area_id'     => ['sometimes', 'integer', Rule::exists('areas', 'id')->where('institution_id', $user->institution_id)],
            'name'        => ['sometimes', 'string', 'max:120'],
            'code'        => ['sometimes', 'string', 'max:20',
                                Rule::unique('subjects', 'code')->where('institution_id', $user->institution_id)->ignore($subjectId)],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'course_type' => ['sometimes', 'nullable', 'string', 'max:60'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.exists'   => 'El área seleccionada no existe.',
            'code.unique'      => 'Ya existe una materia con ese código.',
        ];
    }
}
