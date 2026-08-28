<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\AcademicStage;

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
        /** @var \App\Models\User $user */
        $user = $this->user();

        $course = $this->route('course');
        $courseId = $course?->id ?? $course;

        return [
            'name'           => ['sometimes', 'string', 'max:60'],
            'level'          => [
                'sometimes',
                'integer',
                'min:1',
                'max:13',
                Rule::unique('courses', 'level')->where('institution_id', $user->institution_id)->ignore($courseId)
            ],
            'academic_stage' => ['sometimes', Rule::enum(AcademicStage::class)],
            'description'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'level.unique' => 'Ya existe un curso con ese nivel.',
        ];
    }
}
