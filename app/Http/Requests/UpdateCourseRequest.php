<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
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
            'name'        => ['required', 'string', 'max:60'],
            'level'       => ['required', 'integer', 'min:1', 'max:13',
                                Rule::unique('courses', 'level')->ignore($this->route('course'), 'id_course')],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'El nombre del grado es obligatorio.',
            'level.required' => 'El nivel es obligatorio.',
            'level.unique'     => 'Ya existe un curso con ese nivel.',
        ];
    }
}
