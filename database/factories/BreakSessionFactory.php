<?php

namespace Database\Factories;

use App\Models\BreakSession;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreakSession>
 */
class BreakSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_class_id' => fn () => SchoolClass::query()->orderBy('name')->value('id') ?? SchoolClass::factory(),
            'date' => today()->addDay(),
            'start' => '10:00',
            'end' => '10:15',
        ];
    }
}
