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

class HomeLoanTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected SchoolClass $ifts;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->user = User::factory()->create();
        $this->ifts = SchoolClass::firstWhere('name', 'IFTS');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function loan(array $overrides = []): array
    {
        return ['classe' => $this->ifts->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-03', ...$overrides];
    }

    public function test_guests_must_log_in(): void
    {
        $this->get(route('loans.create'))->assertRedirect(route('login'));
    }

    public function test_loan_form_is_shown(): void
    {
        $this->actingAs($this->user)
            ->get(route('loans.create'))
            ->assertOk()
            ->assertSee('Porta a casa un visore')
            ->assertSee('name="start_date"', false)
            ->assertSee('Fino a 7 giorni');
    }

    public function test_user_gets_a_random_free_headset_for_the_whole_period(): void
    {
        $response = $this->actingAs($this->user)->post(route('loans.store'), $this->loan())->assertRedirect(route('bookings.index'));

        $loan = $this->user->homeLoans()->sole();
        $this->assertSame('2026-12-01', $loan->start_date->toDateString());
        $this->assertSame('2026-12-03', $loan->end_date->toDateString());
        $this->assertTrue($loan->schoolClass->is($this->ifts));
        $response->assertSessionHas('status', "Puoi portare a casa il {$loan->headset->name} dal 1 dicembre al 3 dicembre.");
    }

    public function test_headsets_with_breaks_booked_in_the_period_are_not_lent(): void
    {
        $booked = Headset::orderBy('name')->take(4)->get();
        foreach ($booked as $headset) {
            Booking::factory()->create(['headset_id' => $headset->id, 'date' => '2026-12-02', 'slot' => '10:45']);
        }

        $this->actingAs($this->user)->post(route('loans.store'), $this->loan())->assertSessionHasNoErrors();

        $this->assertSame(Headset::orderBy('name')->skip(4)->value('id'), $this->user->homeLoans()->value('headset_id'));
    }

    public function test_no_loan_when_no_headset_is_free_for_the_whole_period(): void
    {
        foreach (Headset::all() as $headset) {
            HomeLoan::factory()->create(['headset_id' => $headset->id, 'start_date' => '2026-12-03', 'end_date' => '2026-12-04']);
        }

        $this->actingAs($this->user)
            ->post(route('loans.store'), $this->loan())
            ->assertSessionHasErrors(['start_date' => 'In quei giorni non c\'è nessun visore libero per tutto il periodo.']);
    }

    public function test_returned_headsets_can_be_lent_again(): void
    {
        foreach (Headset::all() as $headset) {
            HomeLoan::factory()->returned()->create(['headset_id' => $headset->id, 'start_date' => '2026-11-30', 'end_date' => '2026-12-04']);
        }

        $this->actingAs($this->user)->post(route('loans.store'), $this->loan())->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidPeriods(): array
    {
        return [
            'starts in the past' => [['start_date' => '2026-11-27'], 'start_date'],
            'ends before it starts' => [['end_date' => '2026-11-30'], 'end_date'],
            'longer than 7 days' => [['end_date' => '2026-12-08'], 'end_date'],
            'too far ahead' => [['start_date' => '2027-03-15', 'end_date' => '2027-03-16'], 'start_date'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidPeriods')]
    public function test_invalid_periods_are_rejected(array $overrides, string $field): void
    {
        $this->actingAs($this->user)->post(route('loans.store'), $this->loan($overrides))->assertSessionHasErrors($field);

        $this->assertDatabaseCount('home_loans', 0);
    }

    public function test_seven_days_are_allowed(): void
    {
        $this->actingAs($this->user)->post(route('loans.store'), $this->loan(['end_date' => '2026-12-07']))->assertSessionHasNoErrors();
    }

    public function test_headsets_at_home_cannot_be_booked_for_breaks(): void
    {
        foreach (Headset::orderBy('name')->take(4)->get() as $headset) {
            HomeLoan::factory()->create(['headset_id' => $headset->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']);
        }
        $during = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-02']);
        $after = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-03']);

        $this->actingAs($this->user)->post(route('bookings.store', $during))->assertSessionHasNoErrors();
        $this->assertSame(Headset::orderBy('name')->skip(4)->value('id'), $this->user->bookings()->sole()->headset_id);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store', $during))
            ->assertSessionHasErrors(['booking' => 'In questa pausa non ci sono più visori liberi.']);

        $this->actingAs(User::factory()->create())->post(route('bookings.store', $after))->assertSessionHasNoErrors();
    }

    public function test_my_bookings_lists_my_loans(): void
    {
        HomeLoan::factory()->for($this->user)->create([
            'headset_id' => Headset::where('name', 'Meta Quest 2')->value('id'),
            'school_class_id' => $this->ifts->id,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-03',
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.index'))
            ->assertSeeInOrder(['In classe', 'A casa', 'Meta Quest 2', 'Dal 1 dicembre al 3 dicembre, classe IFTS']);
    }

    public function test_user_can_cancel_a_loan_before_pick_up_but_not_after(): void
    {
        $future = HomeLoan::factory()->for($this->user)->create(['headset_id' => Headset::first()->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']);
        $started = HomeLoan::factory()->for($this->user)->create(['headset_id' => Headset::first()->id, 'start_date' => '2026-11-30', 'end_date' => '2026-11-30']);

        $this->actingAs($this->user)->delete(route('loans.destroy', $future))->assertSessionHas('status', 'Prestito annullato.');
        $this->assertModelMissing($future);

        $this->actingAs($this->user)->delete(route('loans.destroy', $started))->assertForbidden();
        $this->assertModelExists($started);
    }

    public function test_user_cannot_cancel_someone_elses_loan(): void
    {
        $loan = HomeLoan::factory()->create(['headset_id' => Headset::first()->id]);

        $this->actingAs($this->user)->delete(route('loans.destroy', $loan))->assertForbidden();
    }
}
