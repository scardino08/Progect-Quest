<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->admin = User::factory()->admin()->create();

        $giulia = User::factory()->create(['name' => 'Giulia Verdi']);
        foreach (['Meta Quest 3 n. 1', 'Meta Quest 3 n. 2'] as $name) {
            Booking::factory()->for($giulia)->create(['headset_id' => Headset::where('name', $name)->value('id'), 'date' => '2026-12-01', 'slot' => '10:45']);
        }
        Booking::factory()->for(User::factory()->create(['name' => 'Luca Neri']))->create([
            'headset_id' => Headset::where('name', 'Meta Quest 2')->value('id'), 'date' => '2026-12-01', 'slot' => '10:45',
        ]);
    }

    public function test_admin_calendar_shows_who_booked_which_headsets(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.calendar'))
            ->assertOk()
            ->assertSeeInOrder(['Giulia Verdi', 'Meta Quest 3 n. 1, Meta Quest 3 n. 2', 'Luca Neri', 'Meta Quest 2']);
    }

    public function test_admins_also_see_names_in_the_public_calendars(): void
    {
        $this->actingAs($this->admin)->get(route('home'))->assertSee('Giulia Verdi')->assertSee('Luca Neri');
        $this->actingAs($this->admin)->get(route('calendar'))->assertSee('Giulia Verdi')->assertSee('Luca Neri');
    }

    public function test_admins_from_admin_emails_see_names_too(): void
    {
        config(['auth.admin_emails' => ['prof.rossi@donboscosandona.it']]);

        $this->actingAs(User::factory()->create(['email' => 'prof.rossi@donboscosandona.it']))
            ->get(route('calendar'))
            ->assertSee('Giulia Verdi');
    }

    public function test_regular_users_and_guests_do_not_see_names(): void
    {
        $this->get(route('home'))->assertDontSee('Giulia Verdi')->assertDontSee('Luca Neri');

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))->assertDontSee('Giulia Verdi');
        $this->actingAs($user)->get(route('calendar'))->assertDontSee('Giulia Verdi')->assertDontSee('Luca Neri');
    }

    public function test_regular_users_cannot_open_the_admin_calendar(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.calendar'))->assertForbidden();
    }
}
