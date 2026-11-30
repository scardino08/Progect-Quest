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

    public function test_booking_page_lists_free_and_taken_headsets(): void
    {
        [$taken, $free] = Headset::orderBy('name')->take(2)->get();
        Booking::factory()->create(['headset_id' => $taken->id, 'date' => '2026-12-01', 'slot' => '10:45']);

        $this->actingAs($this->user)
            ->get(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']))
            ->assertOk()
            ->assertSee('10:45–11:00')
            ->assertSee('Già prenotato')
            ->assertSee($free->name);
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
            ->post(route('bookings.store'), ['date' => $date, 'slot' => $slot, 'headsets' => [Headset::first()->id]])
            ->assertSessionHasErrors('slot');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_can_book_several_headsets_at_once(): void
    {
        $headsets = Headset::orderBy('name')->take(3)->pluck('id')->all();

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'headsets' => $headsets])
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', 'Prenotati 3 visori.');

        $this->assertSame(3, $this->user->bookings()->whereDate('date', '2026-12-01')->where('slot', '10:45')->count());
    }

    public function test_user_can_book_later_today(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-11-30', 'slot' => '10:45', 'headsets' => [Headset::first()->id]])
            ->assertSessionHas('status', 'Prenotazione confermata.');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_cannot_book_a_headset_that_is_already_taken(): void
    {
        [$taken, $free] = Headset::orderBy('name')->take(2)->get();
        Booking::factory()->create(['headset_id' => $taken->id, 'date' => '2026-12-01', 'slot' => '10:45']);

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'headsets' => [$free->id, $taken->id]])
            ->assertSessionHasErrors('headsets');

        $this->assertSame(0, $this->user->bookings()->count());
    }

    public function test_cannot_book_an_inactive_headset(): void
    {
        $headset = Headset::factory()->inactive()->create();

        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'headsets' => [$headset->id]])
            ->assertSessionHasErrors('headsets.0');
    }

    public function test_must_choose_at_least_one_headset(): void
    {
        $this->actingAs($this->user)
            ->post(route('bookings.store'), ['date' => '2026-12-01', 'slot' => '10:45', 'headsets' => []])
            ->assertSessionHasErrors(['headsets' => 'Scegli almeno un visore.']);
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
