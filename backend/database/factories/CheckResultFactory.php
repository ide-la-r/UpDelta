<?php

namespace Database\Factories;

use App\Models\CheckResult;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckResult>
 */
class CheckResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'status_code' => 200,
            'response_time_ms' => fake()->numberBetween(20, 800),
            'is_up' => true,
            'content_hash' => hash('sha256', fake()->unique()->uuid()),
            'content_changed' => false,
            'error_message' => null,
            'checked_at' => now(),
        ];
    }

    public function down(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_code' => null,
            'response_time_ms' => null,
            'is_up' => false,
            'content_hash' => null,
            'error_message' => 'Connection timed out',
        ]);
    }

    public function contentChanged(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_changed' => true,
        ]);
    }
}
