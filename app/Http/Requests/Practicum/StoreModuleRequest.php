<?php

namespace App\Http\Requests\Practicum;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreModuleRequest extends FormRequest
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
            'module_number' => ['required', 'integer', 'min:1', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'scheduled_at' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['active', 'archived'])],
        ];
    }
}
