<?php

namespace Database\Factories;

use App\Models\Headset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Headset>
 */
class HeadsetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Meta Quest '.fake()->unique()->numberBetween(1, 999),
            'model' => 'quest-3',
            'notes' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
