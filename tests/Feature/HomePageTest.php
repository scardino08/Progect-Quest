<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\SchoolClass;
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

    public function test_home_page_shows_a_button_for_each_headset_model(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Visori VR per le pause di laboratorio')
            ->assertSee('data-open-dialog="modello-quest-2"', false)
            ->assertSee('data-open-dialog="modello-quest-3"', false)
            ->assertSeeInOrder(['Meta Quest 2', '1 visore nel laboratorio', 'Meta Quest 3', '4 visori nel laboratorio'])
            ->assertSee('Accedi per prenotare');
    }

    public function test_each_model_has_a_dialog_with_3d_preview_and_description(): void
    {
        $this->get(route('home'))
            ->assertSee('<dialog id="modello-quest-3"', false)
            ->assertSee('data-headset-viewer="quest-3"', false)
            ->assertSee('Lenti pancake, più sottili e nitide')
            ->assertSee('data-headset-viewer="quest-2"', false)
            ->assertSee('Controller Touch con anello di tracciamento');
    }

    public function test_inactive_headsets_are_not_counted(): void
    {
        Headset::where('name', 'Meta Quest 3 n. 2')->update(['is_active' => false]);

        $this->get(route('home'))
            ->assertSee('3 visori nel laboratorio')
            ->assertSee('uno dei 4 Meta Quest per una di quelle pause');
    }

    public function test_models_without_active_headsets_are_hidden(): void
    {
        Headset::where('model', 'quest-2')->update(['is_active' => false]);

        $this->get(route('home'))
            ->assertDontSee('data-open-dialog="modello-quest-2"', false)
            ->assertSee('data-open-dialog="modello-quest-3"', false);
    }

    protected function ifts(): SchoolClass
    {
        return SchoolClass::firstWhere('name', 'IFTS');
    }

    public function test_home_lists_the_upcoming_breaks_of_the_chosen_class(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);
        BreakSession::factory()->create(['school_class_id' => SchoolClass::firstWhere('name', '4B')->id, 'date' => '2026-12-01', 'start' => '11:30', 'end' => '11:45']);

        $this->get(route('home', ['classe' => $this->ifts()->id]))
            ->assertOk()
            ->assertSeeInOrder(['Prossime pause', 'La tua classe', 'Domani', '10:00–10:15', '5 su 5 liberi'])
            ->assertDontSee('11:30–11:45')
            ->assertDontSee('Prenotazioni della settimana');
    }

    public function test_home_says_when_there_are_no_breaks(): void
    {
        $this->get(route('home'))->assertSee('Non ci sono pause in programma per questa classe.');
    }

    public function test_breaks_show_which_headsets_are_booked_but_not_by_whom(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-12-01']);
        Booking::factory()->for(User::factory()->create(['name' => 'Giulia Verdi']))->create([
            'headset_id' => Headset::where('name', 'Meta Quest 3 n. 1')->value('id'), 'break_session_id' => $session->id,
            'date' => '2026-12-01', 'slot' => $session->start, 'end' => $session->end,
        ]);

        $this->get(route('home', ['classe' => $this->ifts()->id]))
            ->assertSee('4 su 5 liberi')
            ->assertSee('Prenotati: Meta Quest 3 n. 1')
            ->assertDontSee('Giulia Verdi');
    }

    public function test_guests_are_asked_to_log_in_to_book(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts()->id]);

        $this->get(route('home', ['classe' => $this->ifts()->id]))
            ->assertSee('Accedi per prenotare')
            ->assertDontSee(route('bookings.create', $session));
    }

    public function test_logged_in_users_can_book_from_the_home_page(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts()->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('home', ['classe' => $this->ifts()->id]))
            ->assertSee(route('bookings.create', $session));
    }

    public function test_home_shows_at_most_six_breaks_and_links_to_all(): void
    {
        foreach (range(1, 8) as $day) {
            BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => today()->addDays($day)]);
        }

        $response = $this->get(route('home', ['classe' => $this->ifts()->id]))->assertSee('Tutte le pause');

        $this->assertCount(6, $response->viewData('board')->items);
    }

    public function test_hero_shows_the_next_free_break(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-11-30', 'start' => '09:00', 'end' => '09:15']);
        BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-11-30', 'start' => '11:00', 'end' => '11:15']);

        $this->get(route('home', ['classe' => $this->ifts()->id]))
            ->assertSee('Prossima pausa libera')
            ->assertSeeInOrder(['11:00–11:15', 'oggi', '5 su 5']);
    }

    public function test_hero_skips_full_breaks(): void
    {
        $full = BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-11-30', 'start' => '11:00', 'end' => '11:15']);
        BreakSession::factory()->create(['school_class_id' => $this->ifts()->id, 'date' => '2026-11-30', 'start' => '12:00', 'end' => '12:15']);
        foreach (Headset::all() as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'break_session_id' => $full->id, 'date' => '2026-11-30', 'slot' => '11:00', 'end' => '11:15']);
        }

        $this->get(route('home', ['classe' => $this->ifts()->id]))->assertSeeInOrder(['Prossima pausa libera', '12:00–12:15']);
    }

    public function test_hero_shows_a_3d_headset_instead_of_the_lenses(): void
    {
        $this->get(route('home'))
            ->assertSee('data-headset-hero="quest-3"', false)
            ->assertSee('Modello 3D di un visore Meta Quest 3')
            ->assertDontSee('conic-gradient', false)
            ->assertDontSee('animate-lens', false);
    }

    public function test_hero_says_when_there_is_no_free_break(): void
    {
        $this->get(route('home'))->assertSee('Nessuna pausa libera in programma');
    }
}
