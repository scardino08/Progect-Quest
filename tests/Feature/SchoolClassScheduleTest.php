<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolClassScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected SchoolClass $standard;

    protected SchoolClass $third;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->user = User::factory()->create();
        $this->standard = SchoolClass::firstWhere('name', 'IFTS');
        $this->third = SchoolClass::factory()->create([
            'name' => '3A',
            'breaks' => [['start' => '10:50', 'end' => '11:05'], ['start' => '12:00', 'end' => '12:15']],
        ]);
    }

    public function test_the_lab_classes_are_ifts_and_4b(): void
    {
        $this->assertSame(['3A', '4B', 'IFTS'], SchoolClass::orderBy('name')->pluck('name')->all());

        $this->assertSame(
            ['08:45', '09:45', '10:45', '11:45', '12:45', '13:45'],
            SchoolClass::firstWhere('name', '4B')->slots()->keys()->all(),
        );
    }

    public function test_ifts_monday_breaks(): void
    {
        $this->assertSame([
            '10:00' => ['start' => '10:00', 'end' => '10:15'],
            '11:00' => ['start' => '11:00', 'end' => '11:15'],
            '12:00' => ['start' => '12:00', 'end' => '12:15'],
        ], SchoolClass::firstWhere('name', 'IFTS')->slotsOn(1)->all());
    }

    public function test_ifts_other_days_keep_a_break_at_the_end_of_the_2nd_to_5th_hour(): void
    {
        foreach ([2, 3, 4, 5] as $day) {
            $this->assertSame(['09:45', '10:45', '11:45', '12:45'], SchoolClass::firstWhere('name', 'IFTS')->slotsOn($day)->keys()->all());
        }
    }

    public function test_calendar_shows_each_day_its_own_breaks(): void
    {
        $ifts = SchoolClass::firstWhere('name', 'IFTS');

        $calendar = $this->actingAs($this->user)->get(route('calendar', ['classe' => $ifts->id]))->viewData('calendar');

        // Monday 30 November: 10:00, 11:00 and 12:00; no 10:45 break.
        $this->assertNotNull($calendar->cells['2026-11-30']['11:00']);
        $this->assertNull($calendar->cells['2026-11-30']['10:45']);
        // Tuesday: the other way round.
        $this->assertNotNull($calendar->cells['2026-12-01']['10:45']);
        $this->assertNull($calendar->cells['2026-12-01']['11:00']);
        $this->assertSame(['09:45', '10:00', '10:45', '11:00', '11:45', '12:00', '12:45'], $calendar->slots->keys()->all());
    }

    public function test_a_break_of_another_day_cannot_be_booked(): void
    {
        $ifts = SchoolClass::firstWhere('name', 'IFTS');

        // 11:00 is a Monday break, not a Tuesday one.
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '11:00', 'classe' => $ifts->id, 'quantity' => 1])
            ->assertSessionHasErrors('slot');

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-07', 'slot' => '11:00', 'classe' => $ifts->id, 'quantity' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame('11:15', $this->user->bookings()->sole()->end);
    }

    public function test_class_picker_is_shown_above_the_calendars(): void
    {
        $this->get(route('home'))
            ->assertSeeInOrder(['Prenotazioni della settimana', 'La tua classe', '3A', '4B', 'IFTS', 'Settimana dal'], false)
            ->assertSee('name="classe"', false);

        $this->actingAs($this->user)->get(route('calendar'))->assertSee('La tua classe');
    }

    public function test_calendar_shows_the_breaks_of_the_chosen_class(): void
    {
        $calendar = $this->actingAs($this->user)
            ->get(route('calendar', ['classe' => $this->third->id]))
            ->assertSee('10:50–11:05')
            ->assertSee('12:00–12:15')
            ->assertDontSee('08:45–09:00')
            ->viewData('calendar');

        $this->assertSame(['10:50', '12:00'], $calendar->slots->keys()->all());
    }

    public function test_the_chosen_class_is_remembered(): void
    {
        $this->actingAs($this->user)->get(route('calendar', ['classe' => $this->third->id]));

        $this->actingAs($this->user)->get(route('calendar'))->assertSee('10:50–11:05');
        $this->get(route('home'))->assertSee('10:50–11:05');
    }

    public function test_calendar_links_keep_the_class(): void
    {
        $this->actingAs($this->user)
            ->get(route('calendar', ['classe' => $this->third->id]))
            ->assertSee(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:50', 'classe' => $this->third->id]))
            ->assertSee(route('calendar', ['settimana' => '2026-12-07', 'classe' => $this->third->id]));
    }

    public function test_booking_uses_the_times_of_the_class(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:50', 'classe' => $this->third->id, 'quantity' => 1])
            ->assertSessionHasNoErrors();

        $booking = $this->user->bookings()->sole();
        $this->assertSame('10:50', $booking->slot);
        $this->assertSame('11:05', $booking->end);
        $this->assertTrue($booking->schoolClass->is($this->third));
        $this->assertSame('10:50–11:05', $booking->slotLabel());
    }

    public function test_a_break_of_another_class_cannot_be_booked(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'classe' => $this->third->id, 'quantity' => 1])
            ->assertSessionHasErrors(['slot' => 'Questa pausa non è prenotabile.']);

        $this->actingAs($this->user)
            ->get(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45', 'classe' => $this->third->id]))
            ->assertSessionHas('error');
    }

    public function test_headsets_booked_by_another_class_at_an_overlapping_time_are_not_free(): void
    {
        // Standard 10:45-11:00 overlaps 3A's 10:50-11:05.
        $taken = Headset::orderBy('name')->take(2)->get();
        foreach ($taken as $headset) {
            Booking::factory()->create([
                'headset_id' => $headset->id, 'school_class_id' => $this->standard->id,
                'date' => '2026-12-01', 'slot' => '10:45', 'end' => '11:00',
            ]);
        }

        $calendar = $this->actingAs($this->user)->get(route('calendar', ['classe' => $this->third->id]))->viewData('calendar');
        $this->assertSame(3, $calendar->cells['2026-12-01']['10:50']['free']);
        $this->assertSame(5, $calendar->cells['2026-12-01']['12:00']['free']);

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:50', 'classe' => $this->third->id, 'quantity' => 3])
            ->assertSessionHasNoErrors();

        $this->assertEmpty($this->user->bookings()->pluck('headset_id')->intersect($taken->pluck('id')));

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:50', 'classe' => $this->third->id, 'quantity' => 1])
            ->assertSessionHasErrors(['quantity' => 'In questa pausa non ci sono più visori liberi.']);
    }

    public function test_breaks_that_only_touch_do_not_overlap(): void
    {
        $touching = SchoolClass::factory()->create(['name' => '5C', 'breaks' => [['start' => '11:00', 'end' => '11:15']]]);
        foreach (Headset::all() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45', 'end' => '11:00']);
        }

        $calendar = $this->actingAs($this->user)->get(route('calendar', ['classe' => $touching->id]))->viewData('calendar');

        $this->assertSame(5, $calendar->cells['2026-12-01']['11:00']['free']);
    }

    public function test_my_bookings_show_the_class(): void
    {
        Booking::factory()->for($this->user)->create([
            'headset_id' => Headset::first()->id, 'school_class_id' => $this->third->id,
            'date' => '2026-12-01', 'slot' => '10:50', 'end' => '11:05',
        ]);

        $this->actingAs($this->user)->get(route('bookings.index'))->assertSee('pausa 10:50–11:05, classe 3A');
    }
}
