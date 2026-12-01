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

    public function test_booking_page_asks_how_many_free_headsets_are_needed(): void
    {
        $this->bookFor($this->session);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->session))
            ->assertOk()
            ->assertSee('10:00–10:15')
            ->assertSee('Quanti visori ti servono?')
            ->assertSee('Liberi: 4 su 5')
            ->assertSee('assegnati a caso');

        $this->assertSame(4, substr_count($response->getContent(), 'name="quantity"'));
    }

    public function test_booking_page_says_when_a_break_is_full(): void
    {
        $this->bookFor($this->session, quantity: 5);

        $this->actingAs($this->user)
            ->get(route('bookings.create', $this->session))
            ->assertSee('non ci sono più visori liberi')
            ->assertDontSee('name="quantity"', false);
    }

    public function test_started_breaks_cannot_be_booked(): void
    {
        $started = BreakSession::factory()->create(['date' => '2026-11-30', 'start' => '09:45', 'end' => '10:00']);

        $this->actingAs($this->user)->get(route('bookings.create', $started))->assertRedirect(route('breaks.index'))->assertSessionHas('error');
        $this->actingAs($this->user)->post(route('bookings.store', $started), ['quantity' => 1])->assertSessionHasErrors(['quantity' => 'Questa pausa è già iniziata.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_gets_a_free_headset_assigned(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 1])
            ->assertRedirect(route('bookings.index'));

        $booking = $this->user->bookings()->sole();
        $this->assertTrue($booking->breakSession->is($this->session));
        $this->assertSame('2026-12-01', $booking->date->toDateString());
        $this->assertSame(['10:00', '10:15'], [$booking->slot, $booking->end]);
        $this->assertSame($this->session->school_class_id, $booking->school_class_id);
        $response->assertSessionHas('status', "Ti è stato assegnato il {$booking->headset->name}.");
    }

    public function test_user_can_book_several_headsets_at_once(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 3])
            ->assertSessionHas('status', fn (string $status) => str_starts_with($status, 'Ti sono stati assegnati '));

        $this->assertSame(3, $this->user->bookings()->distinct()->count('headset_id'));
    }

    public function test_only_free_and_active_headsets_are_assigned(): void
    {
        $this->bookFor($this->session, quantity: 2);
        $taken = Booking::pluck('headset_id');
        $inactive = Headset::whereNotIn('id', $taken)->first();
        $inactive->update(['is_active' => false]);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session), ['quantity' => 2])->assertSessionHasNoErrors();

        $assigned = $this->user->bookings()->pluck('headset_id');
        $this->assertCount(2, $assigned);
        $this->assertEmpty($assigned->intersect([...$taken, $inactive->id]));
    }

    public function test_headsets_booked_by_another_class_at_an_overlapping_time_are_not_free(): void
    {
        $other = BreakSession::factory()->create(['date' => '2026-12-01', 'start' => '10:05', 'end' => '10:20', 'school_class_id' => SchoolClass::factory()]);
        $this->bookFor($other, quantity: 4);

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 2])
            ->assertSessionHasErrors(['quantity' => 'In questa pausa è libero solo 1 visore.']);
    }

    public function test_breaks_that_only_touch_do_not_overlap(): void
    {
        $before = BreakSession::factory()->create(['date' => '2026-12-01', 'start' => '09:45', 'end' => '10:00']);
        $this->bookFor($before, quantity: 5);

        $this->actingAs($this->user)->post(route('bookings.store', $this->session), ['quantity' => 5])->assertSessionHasNoErrors();
    }

    public function test_assignment_is_random(): void
    {
        $assigned = collect();

        foreach (range(1, 20) as $attempt) {
            $user = User::factory()->create();
            $this->actingAs($user)->post(route('bookings.store', $this->session), ['quantity' => 1]);
            $assigned->push($user->bookings()->value('headset_id'));
            Booking::query()->delete();
        }

        $this->assertGreaterThan(1, $assigned->unique()->count(), 'The same headset was assigned 20 times in a row.');
    }

    public function test_cannot_book_more_headsets_than_are_free(): void
    {
        $this->bookFor($this->session, quantity: 3);

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 3])
            ->assertSessionHasErrors(['quantity' => 'In questa pausa sono liberi solo 2 visori.']);

        $this->assertSame(0, $this->user->bookings()->count());
    }

    public function test_must_choose_at_least_one_headset(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->session), ['quantity' => 0])
            ->assertSessionHasErrors(['quantity' => 'Scegli almeno un visore.']);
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
