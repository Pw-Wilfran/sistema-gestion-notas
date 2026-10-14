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
        } elseif ($this->user()?->isAdmin() && !$this->has('teacher_id') && $this->filled('enrollment_id')) {
            $enrollment = \App\Models\Enrollment::with('section')->find($this->input('enrollment_id'));
            if ($enrollment?->section?->director_teacher_id) {
                $this->merge([
                    'teacher_id' => $enrollment->section->director_teacher_id,
                ]);
            } else {
                $teacher = \App\Models\Teacher::where('institution_id', $this->user()->institution_id)->first();
                if ($teacher) {
                    $this->merge([
                        'teacher_id' => $teacher->id,
                    ]);
                }
            }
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

        $observationRules = ['required', 'string', 'min:5'];
        if (empty($this->input('course_subject_id')) || $this->input('type') === 'GENERAL') {
            $observationRules[] = 'max:350';
        }

        return [
            'enrollment_id'     => [
                'required',
                Rule::exists('enrollments', 'id')->where(function ($query) use ($user) {
                    $query->where('institution_id', $user?->institution_id);
                }),
            ],
            'period_id'         => ['required', 'exists:periods,id'],
            'teacher_id'        => $teacherRule,
            'course_subject_id' => ['nullable', 'exists:course_subjects,id'],
            'type'              => ['required', Rule::in(['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])],
            'observation'       => $observationRules,
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.exists'    => 'El docente seleccionado no existe o no pertenece a la institución.',
            'enrollment_id.exists' => 'La matrícula seleccionada no existe o no pertenece a la institución.',
            'observation.max'      => 'La observación general no puede exceder los 350 caracteres.',
        ];
    }
}
