<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BreakSessionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected SchoolClass $ifts;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->admin = User::factory()->admin()->create();
        $this->ifts = SchoolClass::firstWhere('name', 'IFTS');
    }

    public function test_the_lab_classes_are_ifts_and_4b(): void
    {
        $this->assertSame(['4B', 'IFTS'], SchoolClass::orderBy('name')->pluck('name')->all());
    }

    public function test_there_is_no_weekly_calendar_anymore(): void
    {
        $this->get('/calendario')->assertNotFound();
        $this->get(route('home'))->assertDontSee('Settimana dal');
    }

    public function test_regular_users_cannot_manage_breaks(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.breaks.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.breaks.store'), ['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'times' => '10:00-10:15'])->assertForbidden();
        $this->assertDatabaseCount('break_sessions', 0);
    }

    public function test_admin_adds_several_breaks_of_a_class_on_a_day(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), [
                'school_class_id' => $this->ifts->id,
                'date' => '2026-12-07',
                'times' => "11.00 / 11.15\n10.00 / 10.15   12:00-12:15",
            ])
            ->assertSessionHas('status', 'Prenotate 3 pause per la IFTS il 7 dicembre.');

        $this->assertSame(
            [['10:00', '10:15'], ['11:00', '11:15'], ['12:00', '12:15']],
            BreakSession::orderBy('start')->get()->map(fn ($session) => [$session->start, $session->end])->all(),
        );
        $this->assertTrue(BreakSession::first()->schoolClass->is($this->ifts));
        $this->assertSame('2026-12-07', BreakSession::first()->date->toDateString());
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidBreaks(): array
    {
        return [
            'not a time' => [['times' => 'dopo pranzo'], 'times', 'non è un orario valido'],
            'ends before it starts' => [['times' => '10:15-10:00'], 'times', 'finisce prima di iniziare'],
            'overlapping' => [['times' => "10:00-10:20\n10:15-10:30"], 'times', 'si sovrappongono'],
            'already started today' => [['date' => '2026-11-30', 'times' => '09:00-09:15'], 'times', 'è già iniziata'],
            'past day' => [['date' => '2026-11-27'], 'date', 'già passato'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidBreaks')]
    public function test_invalid_breaks_are_rejected(array $overrides, string $field, string $message): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), [
                'school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'times' => '10:00-10:15', ...$overrides,
            ])
            ->assertSessionHasErrors($field);

        $this->assertStringContainsString($message, session('errors')->first($field));
        $this->assertDatabaseCount('break_sessions', 0);
    }

    public function test_a_class_cannot_have_two_overlapping_breaks(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);

        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), ['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'times' => '10:10-10:25'])
            ->assertSessionHasErrors(['times' => 'Quel giorno la classe ha già la pausa 10:00-10:15.']);
    }

    public function test_different_classes_can_have_breaks_at_the_same_time(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);

        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), ['school_class_id' => SchoolClass::factory()->create()->id, 'date' => '2026-12-01', 'times' => '10:00-10:15'])
            ->assertSessionHasNoErrors();
    }

    public function test_breaks_can_only_be_set_on_the_class_lesson_days(): void
    {
        $fourB = SchoolClass::firstWhere('name', '4B');

        // Thursday 3 December 2026: IFTS has no lessons, 4B does.
        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), ['school_class_id' => $this->ifts->id, 'date' => '2026-12-03', 'times' => '10:00-10:15'])
            ->assertSessionHasErrors(['date' => 'La IFTS fa lezione solo lunedì, martedì e mercoledì: scegli uno di questi giorni.']);

        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), ['school_class_id' => $fourB->id, 'date' => '2026-12-01', 'times' => '10:00-10:15'])
            ->assertSessionHasErrors(['date' => 'La 4B fa lezione solo giovedì e venerdì: scegli uno di questi giorni.']);

        $this->actingAs($this->admin)
            ->post(route('admin.breaks.store'), ['school_class_id' => $fourB->id, 'date' => '2026-12-03', 'times' => '10:00-10:15'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, BreakSession::count());
    }

    public function test_the_admin_picks_the_day_from_a_calendar_of_lesson_days(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '11:00', 'end' => '11:15']);

        $response = $this->actingAs($this->admin)->get(route('admin.breaks.index'))->assertOk();

        $response->assertSee('data-date-calendar', false)->assertSee('id="classe-pausa"', false);
        $calendar = $response->viewData('calendar');
        $this->assertSame('2026-11-30', $calendar['min']);
        $this->assertSame('2027-01-29', $calendar['max']);
        $this->assertSame([1, 2, 3], $calendar['schoolDays'][$this->ifts->id]);
        $this->assertSame([4, 5], $calendar['schoolDays'][SchoolClass::firstWhere('name', '4B')->id]);
        $this->assertSame(['2026-12-01' => 2], $calendar['breakDays'][$this->ifts->id]->all());
    }

    public function test_the_admin_break_form_shows_each_class_lesson_days(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.breaks.index'))
            ->assertOk()
            ->assertSee('IFTS (lunedì, martedì e mercoledì)')
            ->assertSee('4B (giovedì e venerdì)');
    }

    public function test_admin_sees_upcoming_breaks_of_every_class_with_who_booked(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);
        BreakSession::factory()->create(['school_class_id' => SchoolClass::firstWhere('name', '4B')->id, 'date' => '2026-12-02', 'start' => '11:00', 'end' => '11:15']);
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-11-27']);
        Booking::factory()->for(User::factory()->create(['name' => 'Giulia Verdi']))->create([
            'headset_id' => Headset::where('name', 'Meta Quest 2')->value('id'), 'break_session_id' => $session->id,
            'date' => '2026-12-01', 'slot' => '10:00', 'end' => '10:15',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.breaks.index'))
            ->assertOk()
            ->assertSeeInOrder(['10:00–10:15', 'Classe IFTS', 'Giulia Verdi', 'Meta Quest 2', '11:00–11:15', 'Classe 4B']);

        $this->assertCount(2, $response->viewData('board')->items);
    }

    public function test_admin_can_delete_a_break_with_its_bookings(): void
    {
        $session = BreakSession::factory()->create(['date' => '2026-12-01']);
        $booking = Booking::factory()->create(['headset_id' => Headset::first()->id, 'break_session_id' => $session->id, 'date' => '2026-12-01', 'slot' => '10:00', 'end' => '10:15']);

        $this->actingAs($this->admin)
            ->delete(route('admin.breaks.destroy', $session))
            ->assertSessionHas('status', 'Pausa eliminata, con 1 prenotazione.');

        $this->assertModelMissing($session);
        $this->assertModelMissing($booking);
    }

    public function test_breaks_page_lists_the_breaks_of_the_chosen_class(): void
    {
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '10:00', 'end' => '10:15']);
        BreakSession::factory()->create(['school_class_id' => SchoolClass::firstWhere('name', '4B')->id, 'date' => '2026-12-01', 'start' => '11:30', 'end' => '11:45']);
        BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-11-30', 'start' => '09:00', 'end' => '09:15']);

        $this->get(route('breaks.index', ['classe' => $this->ifts->id]))
            ->assertOk()
            ->assertSee('10:00–10:15')
            ->assertDontSee('11:30–11:45')
            ->assertDontSee('09:00–09:15');
    }

    public function test_admins_see_who_booked_on_the_breaks_page(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01']);
        Booking::factory()->for(User::factory()->create(['name' => 'Giulia Verdi']))->create([
            'headset_id' => Headset::first()->id, 'break_session_id' => $session->id, 'date' => '2026-12-01', 'slot' => $session->start, 'end' => $session->end,
        ]);

        $this->actingAs($this->admin)->get(route('breaks.index', ['classe' => $this->ifts->id]))->assertSee('Giulia Verdi');
        $this->actingAs(User::factory()->create())->get(route('breaks.index', ['classe' => $this->ifts->id]))->assertDontSee('Giulia Verdi');
    }

    public function test_headsets_at_home_are_not_free_for_breaks(): void
    {
        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01']);
        foreach (Headset::orderBy('name')->take(4)->get() as $headset) {
            HomeLoan::factory()->create(['headset_id' => $headset->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.breaks.index'))
            ->assertSee('1 su 5 liberi')
            ->assertSee('Meta Quest 2 (a casa)');
    }
}
