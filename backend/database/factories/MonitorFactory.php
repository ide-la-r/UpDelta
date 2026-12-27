<?php

namespace Database\Factories;

use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->domainWord().' monitor',
            'url' => fake()->unique()->url(),
            'method' => 'GET',
            'interval_minutes' => 5,
            'timeout_seconds' => 10,
            'expected_status' => 200,
            'is_active' => true,
            'last_checked_at' => null,
            'last_content_hash' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
