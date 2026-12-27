<?php

namespace App\Http\Requests;

use App\Models\Monitor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMonitorRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'url' => ['sometimes', 'required', 'string', 'max:2048', 'url:http,https'],
            'method' => ['sometimes', 'required', 'string', Rule::in(Monitor::METHODS)],
            'interval_minutes' => [
                'sometimes',
                'required',
                'integer',
                'min:'.Monitor::MIN_INTERVAL_MINUTES,
                'max:'.Monitor::MAX_INTERVAL_MINUTES,
            ],
            'timeout_seconds' => [
                'sometimes',
                'required',
                'integer',
                'min:'.Monitor::MIN_TIMEOUT_SECONDS,
                'max:'.Monitor::MAX_TIMEOUT_SECONDS,
            ],
            'expected_status' => ['sometimes', 'required', 'integer', 'min:100', 'max:599'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('method')) {
            $this->merge([
                'method' => strtoupper((string) $this->input('method')),
            ]);
        }
    }
}
