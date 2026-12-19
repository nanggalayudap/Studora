<?php

namespace App\Http\Requests\Academic;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradeScaleRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'is_default' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.letter_grade' => ['required', 'string', 'max:10'],
            'items.*.min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.max_score' => ['required', 'numeric', 'min:0', 'max:100', 'gte:items.*.min_score'],
            'items.*.grade_point' => ['required', 'numeric', 'min:0', 'max:4'],
        ];
    }
}
