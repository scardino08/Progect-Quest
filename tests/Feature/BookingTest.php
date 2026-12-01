<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected BreakSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->user = User::factory()->create();
        $this->session = BreakSession::factory()->create(['date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);
    }

    protected function bookFor(BreakSession $session, ?User $user = null, int $quantity = 1): void
    {
        Headset::query()->freeAt($session->date, $session->start, $session->end)->take($quantity)->get()
            ->each(fn (Headset $headset) => Booking::factory()->for($user ?? User::factory())->create([
                'headset_id' => $headset->id, 'break_session_id' => $session->id, 'school_class_id' => $session->school_class_id,
                'date' => $session->date, 'slot' => $session->start, 'end' => $session->end,
            ]));
    }

    public function test_guests_must_log_in_to_book(): void
    {
        $this->get(route('bookings.create', $this->session))->assertRedirect(route('login'));
    }

    public function test_booking_page_books_one_headset_for_the_student(): void
    {
        $this->bookFor($this->session);

        $this->actingAs($this->user)
            ->get(route('bookings.create', $this->session))
            ->assertOk()
            ->assertSee('10:00–10:15')
            ->assertSee('Ti viene assegnato 1 visore a caso tra i 4 liberi (su 5).')
            ->assertSee('in una sola pausa al giorno')
            ->assertSee('Prenota il visore')
            ->assertDontSee('name="quantity"', false);
    }

    public function test_booking_page_says_when_a_break_is_full(): void
    {
        $this->bookFor($this->session, quantity: 5);

        $this->actingAs($this->user)
            ->get(route('bookings.create', $this->session))
            ->assertSee('non ci sono più visori liberi')
            ->assertDontSee('Prenota il visore');
    }

    public function test_started_breaks_cannot_be_booked(): void
    {
        $started = BreakSession::factory()->create(['date' => '2026-11-30', 'start' => '09:45', 'end' => '10:00']);

        $this->actingAs($this->user)->get(route('bookings.create', $started))->assertRedirect(route('breaks.index'))->assertSessionHas('error');
        $this->actingAs($this->user)->post(route('bookings.store', $started))->assertSessionHasErrors(['booking' => 'Questa pausa è già iniziata.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_gets_a_free_headset_assigned(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session))
            ->assertRedirect(route('bookings.index'));

        $booking = $this->user->bookings()->sole();
        $this->assertTrue($booking->breakSession->is($this->session));
        $this->assertSame('2026-12-01', $booking->date->toDateString());
        $this->assertSame(['10:00', '10:15'], [$booking->slot, $booking->end]);
        $this->assertSame($this->session->school_class_id, $booking->school_class_id);
        $response->assertSessionHas('status', "Ti è stato assegnato il {$booking->headset->name}.");
    }

    public function test_a_student_gets_only_one_headset_even_when_asking_for_more(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 3])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->user->bookings()->count());

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session))
            ->assertSessionHasErrors(['booking' => 'Hai già un visore in questa pausa: ogni studente ne prenota uno.']);

        $this->assertSame(1, $this->user->bookings()->count());
    }

    public function test_a_student_can_book_only_one_break_per_day(): void
    {
        $later = BreakSession::factory()->create(['school_class_id' => $this->session->school_class_id, 'date' => '2026-12-01', 'start' => '11:00', 'end' => '11:15']);
        $nextDay = BreakSession::factory()->create(['school_class_id' => $this->session->school_class_id, 'date' => '2026-12-02', 'start' => '11:00', 'end' => '11:15']);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session))->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->post(route('bookings.store', $later))
            ->assertSessionHasErrors(['booking' => 'Hai già un visore martedì 1 dicembre nella pausa 10:00–10:15: si può prenotare una sola pausa al giorno. Se vuoi cambiarla, annulla prima quella.']);

        $this->actingAs($this->user)
            ->get(route('bookings.create', $later))
            ->assertSee('si può prenotare una sola pausa al giorno')
            ->assertDontSee('Prenota il visore');

        $this->actingAs($this->user)
            ->get(route('breaks.index', ['classe' => $this->session->school_class_id]))
            ->assertSee('Hai il tuo visore')
            ->assertSee('Hai già una pausa questo giorno')
            ->assertDontSee(route('bookings.create', $later))
            ->assertSee(route('bookings.create', $nextDay));

        $this->actingAs($this->user)->post(route('bookings.store', $nextDay))->assertSessionHasNoErrors();
        $this->assertSame(2, $this->user->bookings()->count());
    }

    public function test_cancelling_frees_the_day_for_another_break(): void
    {
        $later = BreakSession::factory()->create(['school_class_id' => $this->session->school_class_id, 'date' => '2026-12-01', 'start' => '11:00', 'end' => '11:15']);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session));
        $this->actingAs($this->user)->delete(route('bookings.destroy', $this->user->bookings()->sole()));

        $this->actingAs($this->user)->post(route('bookings.store', $later))->assertSessionHasNoErrors();
        $this->assertTrue($this->user->bookings()->sole()->breakSession->is($later));
    }

    public function test_only_free_and_active_headsets_are_assigned(): void
    {
        $this->bookFor($this->session, quantity: 3);
        $taken = Booking::pluck('headset_id');
        $inactive = Headset::whereNotIn('id', $taken)->first();
        $inactive->update(['is_active' => false]);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session))->assertSessionHasNoErrors();

        $assigned = $this->user->bookings()->pluck('headset_id');
        $this->assertCount(1, $assigned);
        $this->assertEmpty($assigned->intersect([...$taken, $inactive->id]));
    }

    public function test_headsets_booked_by_another_class_at_an_overlapping_time_are_not_free(): void
    {
        $other = BreakSession::factory()->create(['date' => '2026-12-01', 'start' => '10:05', 'end' => '10:20', 'school_class_id' => SchoolClass::factory()]);
        $this->bookFor($other, quantity: 5);

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session))
            ->assertSessionHasErrors(['booking' => 'In questa pausa non ci sono più visori liberi.']);
    }

    public function test_breaks_that_only_touch_do_not_overlap(): void
    {
        $before = BreakSession::factory()->create(['date' => '2026-12-01', 'start' => '09:45', 'end' => '10:00']);
        $this->bookFor($before, quantity: 5);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session))->assertSessionHasNoErrors();
    }

    public function test_assignment_is_random(): void
    {
        $assigned = collect();

        foreach (range(1, 20) as $attempt) {
            $user = User::factory()->create();
            $this->actingAs($user)->post(route('bookings.store', $this->session));
            $assigned->push($user->bookings()->value('headset_id'));
            Booking::query()->delete();
        }

        $this->assertGreaterThan(1, $assigned->unique()->count(), 'The same headset was assigned 20 times in a row.');
    }

    public function test_cannot_book_when_the_break_is_full(): void
    {
        $this->bookFor($this->session, quantity: 5);

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session))
            ->assertSessionHasErrors(['booking' => 'In questa pausa non ci sono più visori liberi.']);

        $this->assertSame(0, $this->user->bookings()->count());
    }

    public function test_my_bookings_lists_only_my_upcoming_bookings(): void
    {
        $headset = Headset::first();
        Booking::factory()->for($this->user)->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);
        Booking::factory()->for($this->user)->create(['headset_id' => $headset->id, 'date' => '2026-11-27', 'slot' => '10:45']);
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-02', 'slot' => '10:45']);

        $this->actingAs($this->user)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('datetime="2026-12-01"', false)
            ->assertSee('pausa 10:45–11:00')
            ->assertDontSee('datetime="2026-11-27"', false)
            ->assertDontSee('datetime="2026-12-02"', false);
    }

    public function test_user_can_cancel_an_upcoming_booking(): void
    {
        $booking = Booking::factory()->for($this->user)->create(['headset_id' => Headset::first()->id]);

        $this->actingAs($this->user)
            ->delete(route('bookings.destroy', $booking))
            ->assertSessionHas('status', 'Prenotazione annullata.');

        $this->assertModelMissing($booking);
    }

    public function test_user_cannot_cancel_a_booking_that_has_started(): void
    {
        $booking = Booking::factory()->for($this->user)->create([
            'headset_id' => Headset::first()->id, 'date' => '2026-11-30', 'slot' => '08:45',
        ]);

        $this->actingAs($this->user)->delete(route('bookings.destroy', $booking))->assertForbidden();

        $this->assertModelExists($booking);
    }

    public function test_user_cannot_cancel_someone_elses_booking(): void
    {
        $booking = Booking::factory()->create(['headset_id' => Headset::first()->id]);

        $this->actingAs($this->user)->delete(route('bookings.destroy', $booking))->assertForbidden();

        $this->assertModelExists($booking);
    }
}
