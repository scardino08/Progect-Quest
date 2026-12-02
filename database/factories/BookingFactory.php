<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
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
            'date' => today()->addWeek()->startOfWeek(),
            'slot' => '09:45',
            'end' => fn (array $attributes) => date('H:i', strtotime($attributes['slot']) + 15 * 60),
        ];
    }
}
