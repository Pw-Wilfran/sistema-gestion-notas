<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\SectionShift;

class UpdateSectionRequest extends FormRequest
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

        $section = $this->route('section');
        $sectionId = $section?->id ?? $section;

        return [
            'course_id'           => ['sometimes', 'integer', Rule::exists('courses', 'id')->where('institution_id', $user->institution_id)],
            'academic_year_id'    => ['sometimes', 'integer', Rule::exists('academic_years', 'id')->where('institution_id', $user->institution_id)],
            'director_teacher_id' => ['sometimes', 'nullable', 'integer', Rule::exists('teachers', 'id')->where('institution_id', $user->institution_id)],
            'name'                => ['sometimes', 'string', 'max:10'],
            'classroom'           => ['sometimes', 'nullable', 'string', 'max:60'],
            'capacity'            => ['sometimes', 'integer', 'min:1', 'max:100'],
            'academic_program'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'shift'               => ['sometimes', Rule::in(SectionShift::values())],
            'is_active'           => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(mixed $validator): void
    {
        $validator->after(function ($v) {
            $section = $this->route('section');
            $sectionId = $section?->id ?? $section;

            // Only validate uniqueness if course_id, academic_year_id, and name are provided
            if ($this->has('course_id') && $this->has('academic_year_id') && $this->has('name')) {
                $exists = \App\Models\Section::where('course_id', $this->course_id)
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('name', $this->name)
                    ->where('id', '!=', $sectionId)
                    ->exists();

                if ($exists) {
                    $v->errors()->add(
                        'name',
                        'Ya existe una sección con ese nombre para este grado y año.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'shift.in' => 'La jornada debe ser MORNING, AFTERNOON o FULL.',
        ];
    }
}
