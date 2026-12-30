<?php

namespace App\Http\Requests\Practicum;

use App\Models\Practicant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePracticantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nim')) {
            $this->merge([
                'nim' => strtoupper(trim((string) $this->input('nim'))),
            ]);
        }

        if ($this->has('full_name')) {
            $this->merge([
                'full_name' => trim((string) $this->input('full_name')),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $practicantId = $this->route('practicant')?->id;

        return [
            'nim' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9.\-_\/]+$/',
                Rule::unique(Practicant::class, 'nim')->ignore($practicantId),
            ],
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.unique' => 'NIM ini sudah terdaftar pada data master praktikan.',
            'nim.regex' => 'NIM hanya boleh berisi huruf, angka, titik, garis hubung, garis bawah, atau garis miring.',
        ];
    }
}
