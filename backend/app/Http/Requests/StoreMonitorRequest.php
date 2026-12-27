<?php

namespace App\Http\Requests;

use App\Models\Monitor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitorRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'method' => ['sometimes', 'string', Rule::in(Monitor::METHODS)],
            'interval_minutes' => [
                'sometimes',
                'integer',
                'min:'.Monitor::MIN_INTERVAL_MINUTES,
                'max:'.Monitor::MAX_INTERVAL_MINUTES,
            ],
            'timeout_seconds' => [
                'sometimes',
                'integer',
                'min:'.Monitor::MIN_TIMEOUT_SECONDS,
                'max:'.Monitor::MAX_TIMEOUT_SECONDS,
            ],
            'expected_status' => ['sometimes', 'integer', 'min:100', 'max:599'],
            'is_active' => ['sometimes', 'boolean'],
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
