<?php

namespace App\Http\Requests\Practicum;

use App\Models\Assessment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentRequest extends FormRequest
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
            'practicum_class_id' => ['required', 'integer', 'exists:practicum_classes,id'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'name' => ['required', 'string', 'max:255'],
            'assessment_type' => ['required', 'string', Rule::in(array_keys(Assessment::typeOptions()))],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'included_in_final' => ['nullable', 'boolean'],
            'is_required' => ['nullable', 'boolean'],
            'status' => ['required', 'string', Rule::in(['active', 'archived'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
