<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');
    }

    public function test_home_page_lists_the_labs_headsets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Visori VR per le pause di laboratorio')
            ->assertSeeInOrder(['Meta Quest 2', 'Meta Quest 3 n. 1', 'Meta Quest 3 n. 2', 'Meta Quest 3 n. 3', 'Meta Quest 3 n. 4'])
            ->assertSee('Accedi per prenotare');
    }

    public function test_inactive_headsets_are_not_listed(): void
    {
        Headset::where('name', 'Meta Quest 3 n. 2')->update(['is_active' => false]);

        $this->get(route('home'))->assertDontSee('Meta Quest 3 n. 2')->assertSee('4 Meta Quest per quella pausa');
    }

    public function test_home_shows_this_weeks_calendar_to_guests(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Prenotazioni della settimana')
            ->assertSee('Settimana dal 30 novembre al 4 dicembre 2026')
            ->assertSeeInOrder(['lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì'])
            ->assertSee('08:45–09:00');
    }

    public function test_calendar_shows_which_headsets_are_booked_but_not_by_whom(): void
    {
        $user = User::factory()->create(['name' => 'Giulia Verdi']);
        $headset = Headset::where('name', 'Meta Quest 3 n. 1')->first();
        Booking::factory()->for($user)->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:45']);

        $this->get(route('home'))
            ->assertSee('4 su 5 liberi')
            ->assertSee('Prenotati: Meta Quest 3 n. 1')
            ->assertDontSee('Giulia Verdi');
    }

    public function test_guests_cannot_follow_booking_links(): void
    {
        $this->get(route('home'))
            ->assertDontSee(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']));
    }

    public function test_logged_in_users_can_book_from_the_home_calendar(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee(route('calendar'))
            ->assertSee(route('bookings.create', ['data' => '2026-12-01', 'fascia' => '10:45']));
    }

    public function test_home_calendar_can_show_another_week(): void
    {
        $headset = Headset::first();
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-09', 'slot' => '11:45']);

        $this->get(route('home', ['settimana' => '2026-12-07']))
            ->assertOk()
            ->assertSee('Settimana dal 7 dicembre')
            ->assertSee('Prenotati: '.$headset->name)
            ->assertSee(route('home', ['settimana' => '2026-12-14']).'#calendario');
    }

    public function test_invalid_week_is_rejected(): void
    {
        $this->get(route('home', ['settimana' => 'ieri']))->assertSessionHasErrors('settimana');
    }

    public function test_hero_shows_the_next_free_break(): void
    {
        // At 10:00 on Monday the next break is 10:45-11:00.
        $this->get(route('home'))
            ->assertSee('Prossima pausa libera')
            ->assertSeeInOrder(['10:45–11:00', 'oggi', '5 su 5']);
    }

    public function test_hero_skips_full_breaks(): void
    {
        foreach (Headset::all() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-11-30', 'slot' => '10:45']);
        }

        $this->get(route('home'))->assertSeeInOrder(['Prossima pausa libera', '11:45–12:00']);
    }
}
