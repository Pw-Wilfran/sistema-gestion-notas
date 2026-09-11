<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->user()?->isTeacher() && !$this->has('teacher_id')) {
            $this->merge([
                'teacher_id' => $this->user()->teacher?->id,
            ]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $teacherRule = ['required'];

        if ($user?->isTeacher()) {
            $myTeacherId = $user->teacher?->id;
            $teacherRule[] = function ($attribute, $value, $fail) use ($myTeacherId) {
                if ((int) $value !== (int) $myTeacherId) {
                    $fail('No puede atribuir observaciones a otro docente.');
                }
            };
        } else {
            $teacherRule[] = Rule::exists('teachers', 'id')->where(function ($query) use ($user) {
                $query->where('institution_id', $user?->institution_id);
            });
        }

        return [
            'enrollment_id'     => ['required', 'exists:enrollments,id'],
            'period_id'         => ['required', 'exists:periods,id'],
            'teacher_id'        => $teacherRule,
            'course_subject_id' => ['nullable', 'exists:course_subjects,id'],
            'type'              => ['required', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => ['required', 'string', 'min:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.exists' => 'El docente seleccionado no existe o no pertenece a la institución.',
        ];
    }
}
