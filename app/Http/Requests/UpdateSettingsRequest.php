<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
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
            'timezone' => ['required', 'string', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'UTC'])],
            'theme' => ['required', 'string', Rule::in(['light', 'dark', 'system'])],
            'ai_enabled' => ['nullable', 'boolean'],
            'ai_model' => ['nullable', 'string', 'max:120'],
            'practicum_default_max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'pomodoro_focus_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'pomodoro_short_break_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'pomodoro_long_break_minutes' => ['required', 'integer', 'min:5', 'max:90'],
            'pomodoro_sessions_before_long_break' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }
}
