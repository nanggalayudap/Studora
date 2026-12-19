<?php

namespace App\Http\Requests\Academic;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertAcademicGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'grade_scale_id' => ['nullable', 'integer', 'exists:grade_scales,id'],
            'numeric_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'letter_grade' => ['nullable', 'string', 'max:10'],
            'grade_point' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'status' => ['required', 'string', Rule::in(['draft', 'final'])],
            'is_included_in_gpa' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
