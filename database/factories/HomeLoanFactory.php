<?php

namespace Database\Factories;

use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeLoan>
 */
class HomeLoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'headset_id' => Headset::factory(),
            'school_class_id' => fn () => SchoolClass::query()->orderBy('name')->value('id'),
            'start_date' => today()->addDay(),
            'end_date' => today()->addDays(3),
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => ['returned_at' => now()]);
    }
}
