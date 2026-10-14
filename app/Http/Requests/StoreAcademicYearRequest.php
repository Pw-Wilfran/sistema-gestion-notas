<?php

namespace App\Http\Requests;

use App\Enums\AcademicYearStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicYearRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->user() && $this->user()->institution_id) {
            $this->merge([
                'institution_id' => $this->user()->institution_id,
            ]);
        }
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
            'grading_system_id' => ['required', 'integer', Rule::exists('grading_systems', 'id')->where('institution_id', $user?->institution_id)],
            'institution_id'    => ['nullable', 'integer', 'exists:institutions,id'],
            'year'              => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('academic_years', 'year')->where('institution_id', $user?->institution_id)],
            'is_active'         => ['boolean'],
            'status'            => ['required', Rule::in([
                AcademicYearStatus::ACTIVE->value,
                AcademicYearStatus::INACTIVE->value,
            ])],
            'start_date'        => ['required', 'date'],
            'end_date'          => ['required', 'date', 'after:start_date'],
        ];
    }
}
