<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->admin = User::factory()->admin()->create();
    }

    public function test_regular_users_cannot_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_link_opens_the_dashboard(): void
    {
        $this->actingAs($this->admin)->get(route('home'))->assertSee(route('admin.dashboard'));
    }

    public function test_dashboard_shows_the_totals(): void
    {
        $headset = Headset::first();
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-11-30', 'slot' => '10:45']);
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-02', 'slot' => '10:45']);
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-09', 'slot' => '10:45']);
        Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-11-27', 'slot' => '10:45']);
        Headset::where('name', 'Meta Quest 3 n. 4')->update(['is_active' => false]);

        $stats = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->viewData('stats');

        $this->assertSame(1, $stats['today']);
        $this->assertSame(2, $stats['week']);
        $this->assertSame(3, $stats['upcoming']);
        $this->assertSame(4, $stats['headsets']);
        $this->assertSame(5, $stats['headsetsTotal']);
        // The four people who booked are students; the admin is not counted.
        $this->assertSame(4, $stats['students']);
    }

    public function test_dashboard_lists_todays_bookings_by_break(): void
    {
        BreakSession::factory()->create(['date' => '2026-11-30', 'start' => '11:45', 'end' => '12:00']);
        $user = User::factory()->create(['name' => 'Giulia Verdi']);
        Booking::factory()->for($user)->create([
            'headset_id' => Headset::where('name', 'Meta Quest 2')->value('id'), 'date' => '2026-11-30', 'slot' => '11:45',
        ]);
        Booking::factory()->for(User::factory()->create(['name' => 'Luca Neri']))->create([
            'headset_id' => Headset::first()->id, 'date' => '2026-12-01', 'slot' => '11:45',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Oggi', '11:45–12:00', 'Giulia Verdi', 'Meta Quest 2']);

        $todaySection = str($response->getContent())->between('id="oggi"', 'id="utilizzo"');
        $this->assertStringContainsString('Giulia Verdi', $todaySection);
        $this->assertStringNotContainsString('Luca Neri', $todaySection);
    }

    public function test_dashboard_shows_new_users_and_latest_bookings_with_their_headsets(): void
    {
        $this->travelTo('2026-11-25 09:00:00');
        User::factory()->create(['name' => 'Iscritto Vecchio']);
        $this->travelBack();
        $this->travelTo('2026-11-30 10:00:00');

        $marta = User::factory()->create(['name' => 'Marta Blu']);
        foreach (Headset::whereIn('name', ['Meta Quest 3 n. 1', 'Meta Quest 3 n. 2'])->get() as $headset) {
            Booking::factory()->for($marta)->create(['headset_id' => $headset->id, 'date' => '2026-12-01', 'slot' => '10:00', 'end' => '10:15']);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Ultimi iscritti', 'Marta Blu', 'Iscritto Vecchio'])
            ->assertSeeInOrder(['Ultime prenotazioni', 'Marta Blu', 'ha prenotato 2 visori', 'Meta Quest 3 n. 1', 'Meta Quest 3 n. 2']);
    }

    public function test_free_headsets_count_the_bookings_of_the_next_break(): void
    {
        // Monday 10:00: the 09:45 break is over, the 10:30 one is next.
        $over = BreakSession::factory()->create(['date' => '2026-11-30', 'start' => '09:45', 'end' => '10:00']);
        $next = BreakSession::factory()->create(['school_class_id' => SchoolClass::firstWhere('name', 'IFTS')->id, 'date' => '2026-11-30', 'start' => '10:30', 'end' => '10:45']);
        foreach ([$over, $over, $next] as $i => $session) {
            Booking::factory()->create([
                'headset_id' => Headset::orderBy('name')->skip($i)->value('id'), 'break_session_id' => $session->id,
                'date' => $session->date, 'slot' => $session->start, 'end' => $session->end,
            ]);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder(['visori liberi nella prossima pausa', '4 su 5', 'oggi 10:30–10:45, IFTS']);
    }

    public function test_dashboard_says_when_there_are_no_bookings_today(): void
    {
        BreakSession::factory()->create(['date' => '2026-11-30', 'start' => '11:45', 'end' => '12:00']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('Nessuna prenotazione per oggi.');
    }

    public function test_dashboard_says_when_there_are_no_breaks_today(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Oggi non ci sono pause.')
            ->assertSee(route('admin.breaks.index'));
    }

    public function test_dashboard_shows_the_usage_of_each_headset_over_the_last_30_days(): void
    {
        $quest2 = Headset::where('name', 'Meta Quest 2')->first();
        foreach (['2026-11-30', '2026-11-20', '2026-11-01'] as $date) {
            Booking::factory()->create(['headset_id' => $quest2->id, 'date' => $date, 'slot' => '08:45']);
        }
        // Too old, and in the future: not counted.
        Booking::factory()->create(['headset_id' => $quest2->id, 'date' => '2026-10-31', 'slot' => '08:45']);
        Booking::factory()->create(['headset_id' => $quest2->id, 'date' => '2026-12-01', 'slot' => '08:45']);

        $usage = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Meta Quest 2: 3 pause prenotate')
            ->viewData('usage');

        $this->assertSame(3, $usage->firstWhere('name', 'Meta Quest 2')->recent_bookings_count);
        $this->assertSame(0, $usage->firstWhere('name', 'Meta Quest 3 n. 1')->recent_bookings_count);
    }

    public function test_emails_in_admin_emails_are_administrators(): void
    {
        config(['auth.admin_emails' => ['prof.rossi@donboscosandona.it']]);
        $user = User::factory()->create(['email' => 'Prof.Rossi@donboscosandona.it']);

        $this->assertFalse($user->is_admin);
        $this->assertTrue($user->isAdmin());
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_other_users_are_not_administrators_through_admin_emails(): void
    {
        config(['auth.admin_emails' => ['prof.rossi@donboscosandona.it']]);

        $this->actingAs(User::factory()->create(['email' => 'mario@donboscosandona.it']))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admins_from_admin_emails_cannot_be_demoted_from_the_site(): void
    {
        config(['auth.admin_emails' => ['prof.rossi@donboscosandona.it']]);
        $user = User::factory()->create(['email' => 'prof.rossi@donboscosandona.it']);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $user), ['is_admin' => 0])
            ->assertSessionHas('error');

        $this->assertTrue($user->fresh()->isAdmin());
    }
}
