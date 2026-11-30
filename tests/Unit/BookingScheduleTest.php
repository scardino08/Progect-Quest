<?php

namespace Tests\Unit;

use App\Support\BookingSchedule;
use Tests\TestCase;

class BookingScheduleTest extends TestCase
{
    public function test_headsets_are_booked_for_the_15_minute_break_of_every_hour(): void
    {
        $this->assertSame([
            '08:45' => ['start' => '08:45', 'end' => '09:00'],
            '09:45' => ['start' => '09:45', 'end' => '10:00'],
            '10:45' => ['start' => '10:45', 'end' => '11:00'],
            '11:45' => ['start' => '11:45', 'end' => '12:00'],
            '12:45' => ['start' => '12:45', 'end' => '13:00'],
            '13:45' => ['start' => '13:45', 'end' => '14:00'],
        ], (new BookingSchedule)->slots()->all());
    }

    public function test_slots_follow_the_configured_times(): void
    {
        config([
            'booking.day_start' => '14:00',
            'booking.day_end' => '17:00',
            'booking.block_minutes' => 90,
            'booking.break_minutes' => 20,
        ]);

        $this->assertSame(
            ['15:10' => ['start' => '15:10', 'end' => '15:30'], '16:40' => ['start' => '16:40', 'end' => '17:00']],
            (new BookingSchedule)->slots()->all(),
        );
    }

    public function test_slot_label_shows_start_and_end(): void
    {
        $this->assertSame('10:45–11:00', (new BookingSchedule)->slotLabel('10:45'));
    }
}
