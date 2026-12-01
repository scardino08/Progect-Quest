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
            'name' => fake()->unique()->numberBetween(1, 5).fake()->randomElement(['A', 'B', 'C', 'D']).' '.fake()->unique()->word(),
            'breaks' => array_fill_keys([1, 2, 3, 4, 5], [
                ['start' => '09:00', 'end' => '09:15'],
                ['start' => '10:00', 'end' => '10:15'],
                ['start' => '11:00', 'end' => '11:15'],
            ]),
        ];
    }
}
