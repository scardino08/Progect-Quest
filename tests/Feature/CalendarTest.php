<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');
    }

    public function test_guests_must_log_in(): void
    {
        $this->get(route('calendar'))->assertRedirect(route('login'));
    }

    public function test_shows_the_school_days_of_the_current_week(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('calendar'))
            ->assertOk()
            ->assertSeeInOrder(['lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì'])
            ->assertDontSee('sabato')
            ->assertSee('08:45–09:00')
            ->assertSee('13:45–14:00');
    }

    public function test_counts_free_headsets_and_links_to_booking(): void
    {
        $headset = Headset::first();
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);

        $this->actingAs(User::factory()->create())
            ->get(route('calendar'))
            ->assertSee('4 su 5 liberi')
            ->assertSee(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']));
    }

    public function test_full_slots_are_not_bookable(): void
    {
        foreach (Headset::all() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('calendar'))
            ->assertSee('Al completo')
            ->assertDontSee(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']));
    }

    public function test_past_slots_are_not_bookable(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('calendar'))
            ->assertDontSee(route('bookings.create', ['data' => '2026-11-30', 'fascia' => '09:45']))
            ->assertSee(route('bookings.create', ['data' => '2026-11-30', 'fascia' => '10:45']));
    }

    public function test_shows_how_many_headsets_the_user_booked(): void
    {
        $user = User::factory()->create();
        Booking::factory()->for($user)->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-02', 'slot' => '11:45']);

        $this->actingAs($user)->get(route('calendar'))->assertSee('Ne hai 1');
    }

    public function test_can_move_to_another_week(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('calendar', ['settimana' => '2026-12-09']))
            ->assertOk()
            ->assertSee('Settimana dal 7 dicembre');
    }

    public function test_inactive_headsets_are_not_counted(): void
    {
        Headset::first()->update(['is_active' => false]);

        $this->actingAs(User::factory()->create())->get(route('calendar'))->assertSee('4 su 4 liberi');
    }

    public function test_counts_bookings_on_the_last_day_of_the_week(): void
    {
        config(['booking.days' => [1, 2, 3, 4, 5, 6, 7]]);
        SchoolClass::query()->each(fn (SchoolClass $class) => $class->update(['breaks' => [['start' => '10:45', 'end' => '11:00']]]));
        Booking::factory()->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-06', 'slot' => '10:45']);

        $calendar = $this->actingAs(User::factory()->create())->get(route('calendar'))->viewData('calendar');

        $this->assertSame(4, $calendar->cells['2026-12-06']['10:45']['free']);
    }
}
