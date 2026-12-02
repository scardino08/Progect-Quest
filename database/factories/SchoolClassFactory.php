<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->numberBetween(1, 5).fake()->randomElement(['A', 'C', 'D', 'E']).' '.fake()->unique()->word(),
            'school_days' => [1, 2, 3, 4, 5],
        ];
    }
}
