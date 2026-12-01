<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->user = User::factory()->create();
    }

    public function test_booking_page_asks_how_many_free_headsets_are_needed(): void
    {
        Booking::factory()->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-01', 'slot' => '10:45']);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']))
            ->assertOk()
            ->assertSee('10:45–11:00')
            ->assertSee('Quanti visori ti servono?')
            ->assertSee('Liberi: 4 su 5')
            ->assertSee('assegnati a caso');

        $this->assertSame(4, $response->viewData('free'));
        $this->assertSame(4, substr_count($response->getContent(), 'name="quantity"'));
    }

    public function test_booking_page_says_when_a_break_is_full(): void
    {
        foreach (Headset::all() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);
        }

        $this->actingAs($this->user)
            ->get(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']))
            ->assertSee('non ci sono più visori liberi')
            ->assertDontSee('name="quantity"', false);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unbookableSlots(): array
    {
        return [
            'slot already started' => ['2026-11-30', '09:45'],
            'past day' => ['2026-11-27', '10:45'],
            'saturday' => ['2026-12-05', '10:45'],
            'beyond the booking window' => ['2027-01-04', '10:45'],
            'unknown slot' => ['2026-12-01', '10:30'],
        ];
    }

    #[DataProvider('unbookableSlots')]
    public function test_booking_page_rejects_unbookable_slots(string $date, string $slot): void
    {
        $this->actingAs($this->user)
            ->get(route('bookings.create', ['data' => $date, 'fascia' => $slot]))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    #[DataProvider('unbookableSlots')]
    public function test_cannot_book_unbookable_slots(string $date, string $slot): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => $date, 'slot' => $slot, 'quantity' => 1])
            ->assertSessionHasErrors('slot');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_gets_a_free_headset_assigned(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-11-30', 'slot' => '10:45', 'quantity' => 1])
            ->assertRedirect(route('bookings.index'));

        $booking = $this->user->bookings()->sole();
        $this->assertSame('10:45', $booking->slot);
        $this->assertSame('2026-11-30', $booking->date->toDateString());
        $response->assertSessionHas('status', "Ti è stato assegnato il {$booking->headset->name}.");
    }

    public function test_user_can_book_several_headsets_at_once(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'quantity' => 3])
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', fn (string $status) => str_starts_with($status, 'Ti sono stati assegnati '));

        $this->assertSame(3, $this->user->bookings()->whereDate('date', '2026-12-01')->where('slot', '10:45')->distinct()->count('headset_id'));
    }

    public function test_only_free_and_active_headsets_are_assigned(): void
    {
        $taken = Headset::orderBy('name')->take(2)->get();
        foreach ($taken as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);
        }
        $inactive = Headset::orderBy('name')->skip(2)->first();
        $inactive->update(['is_active' => false]);

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'quantity' => 2])
            ->assertSessionHasNoErrors();

        $assigned = $this->user->bookings()->pluck('headset_id');
        $this->assertCount(2, $assigned);
        $this->assertEmpty($assigned->intersect([...$taken->pluck('id'), $inactive->id]));
    }

    public function test_assignment_is_random(): void
    {
        $assigned = collect();

        foreach (range(1, 20) as $attempt) {
            $user = User::factory()->create();
            $this->actingAs($user)->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'quantity' => 1]);
            $assigned->push($user->bookings()->value('headset_id'));
            Booking::query()->delete();
        }

        $this->assertGreaterThan(1, $assigned->unique()->count(), 'The same headset was assigned 20 times in a row.');
    }

    public function test_cannot_book_more_headsets_than_are_free(): void
    {
        foreach (Headset::orderBy('name')->take(3)->get() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);
        }

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'quantity' => 3])
            ->assertSessionHasErrors(['quantity' => 'In questa pausa sono liberi solo 2 visori.']);

        $this->assertSame(0, $this->user->bookings()->count());
    }

    public function test_must_choose_at_least_one_headset(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'quantity' => 0])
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
            'headset_id' => Headset::first()->id, 'date' => '2026-11-30', 'slot' => '09:45',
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
