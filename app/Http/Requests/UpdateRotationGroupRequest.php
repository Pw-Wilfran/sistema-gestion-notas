<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRotationGroupRequest extends FormRequest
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
            'name'             => ['sometimes', 'string', 'max:100'],
            'description'      => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if ($this->has('section_id')) {
                    $rotationGroup = $this->route('rotation_group');
                    $groupId = is_object($rotationGroup) ? $rotationGroup->id : (int) $rotationGroup;
                    $group = \App\Models\RotationGroup::find($groupId);
                    if ($group && (int) $this->input('section_id') !== (int) $group->section_id) {
                        $validator->errors()->add(
                            'section_id',
                            'La sección del grupo de rotación es inmutable y no puede modificarse.'
                        );
                    }
                }
            }
        ];
    }
}
