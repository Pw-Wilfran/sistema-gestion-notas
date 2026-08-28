<?php

namespace App\Http\Requests;

use App\Enums\AcademicYearStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicYearRequest extends FormRequest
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

        $year = $this->route('academic_year');
        $yearId = $year?->id ?? $year;

        return [
            'grading_system_id' => ['sometimes', 'integer', Rule::exists('grading_systems', 'id')->where('institution_id', $user->institution_id)],
            'institution_id'    => ['sometimes', 'integer', 'exists:institutions,id'],
            'year'              => [
                'sometimes',
                'integer',
                'min:2000',
                'max:2100',
                Rule::unique('academic_years', 'year')->where('institution_id', $user->institution_id)->ignore($yearId)
            ],
            'is_active'         => ['sometimes', 'boolean'],
            'status'            => ['sometimes', Rule::in(AcademicYearStatus::values())],
            'start_date'        => ['sometimes', 'date'],
            'end_date'          => ['sometimes', 'date', 'after:start_date'],
        ];
    }
}
