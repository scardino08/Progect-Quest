<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingsByClassTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected SchoolClass $ifts;

    protected SchoolClass $fourB;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 10:00.
        $this->travelTo('2026-11-30 10:00:00');

        $this->admin = User::factory()->admin()->create();
        $this->ifts = SchoolClass::firstWhere('name', 'IFTS');
        $this->fourB = SchoolClass::firstWhere('name', '4B');

        $headset = Headset::where('name', 'Meta Quest 2')->first();
        $quest3 = Headset::where('name', 'Meta Quest 3 n. 1')->first();

        Booking::factory()->for(User::factory()->create(['name' => 'Anna IFTS']))->create([
            'headset_id' => $headset->id, 'school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'slot' => '10:45',
        ]);
        Booking::factory()->for(User::factory()->create(['name' => 'Bruno 4B']))->create([
            'headset_id' => $headset->id, 'school_class_id' => $this->fourB->id, 'date' => '2026-12-02', 'slot' => '10:45',
        ]);
        HomeLoan::factory()->for(User::factory()->create(['name' => 'Carla IFTS']))->create([
            'headset_id' => $quest3->id, 'school_class_id' => $this->ifts->id, 'start_date' => '2026-11-30', 'end_date' => '2026-12-01',
        ]);
        HomeLoan::factory()->for(User::factory()->create(['name' => 'Dario 4B']))->create([
            'headset_id' => $quest3->id, 'school_class_id' => $this->fourB->id, 'start_date' => '2026-12-03', 'end_date' => '2026-12-04',
        ]);
    }

    public function test_page_has_one_part_per_class(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee(route('admin.bookings', ['classe' => $this->fourB->id]))
            ->assertSee(route('admin.bookings', ['classe' => $this->ifts->id]))
            ->assertSeeInOrder(['4B', '1 in classe, 1 a casa', 'IFTS', '1 in classe, 1 a casa']);
    }

    public function test_each_class_is_split_into_in_class_and_at_home(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bookings', ['classe' => $this->ifts->id]))
            ->assertSeeInOrder(['In classe', 'Anna IFTS', 'A casa', 'Carla IFTS'])
            ->assertDontSee('Bruno 4B')
            ->assertDontSee('Dario 4B');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings', ['classe' => $this->fourB->id]))
            ->assertSeeInOrder(['In classe', 'Bruno 4B', 'A casa', 'Dario 4B'])
            ->assertDontSee('Anna IFTS')
            ->assertDontSee('Carla IFTS');
    }

    public function test_loan_status_is_shown(): void
    {
        $this->actingAs($this->admin)->get(route('admin.bookings', ['classe' => $this->ifts->id]))->assertSee('A casa')->assertSee('Restituito');
        $this->actingAs($this->admin)->get(route('admin.bookings', ['classe' => $this->fourB->id]))->assertSee('Da ritirare');

        $this->travelTo('2026-12-02 10:00:00');
        $this->actingAs($this->admin)->get(route('admin.bookings', ['classe' => $this->ifts->id]))->assertSee('In ritardo');
    }

    public function test_admin_can_mark_a_headset_as_returned(): void
    {
        $loan = HomeLoan::firstWhere('school_class_id', $this->ifts->id);

        $this->actingAs($this->admin)
            ->patch(route('admin.loans.returned', $loan))
            ->assertSessionHas('status', 'Meta Quest 3 n. 1 segnato come restituito.');

        $this->assertTrue($loan->fresh()->isReturned());
        $this->actingAs($this->admin)->get(route('admin.bookings', ['classe' => $this->ifts->id]))->assertDontSee('Carla IFTS');

        $session = BreakSession::factory()->create(['school_class_id' => $this->ifts->id, 'date' => '2026-12-01', 'start' => '12:00', 'end' => '12:15']);
        // Back from home: all five headsets are free for a break that day.
        foreach (range(1, 5) as $student) {
            $this->actingAs(User::factory()->create())->post(route('bookings.store', $session))->assertSessionHasNoErrors();
        }
        $this->assertSame(5, $session->bookings()->distinct()->count('headset_id'));
    }

    public function test_admin_can_cancel_any_loan(): void
    {
        $loan = HomeLoan::firstWhere('school_class_id', $this->ifts->id);

        $this->actingAs($this->admin)->delete(route('loans.destroy', $loan))->assertSessionHas('status');

        $this->assertModelMissing($loan);
    }

    public function test_regular_users_cannot_mark_returned(): void
    {
        $loan = HomeLoan::first();

        $this->actingAs(User::factory()->create())->patch(route('admin.loans.returned', $loan))->assertForbidden();
        $this->actingAs($loan->user)->patch(route('admin.loans.returned', $loan))->assertForbidden();
    }

    public function test_filter_by_day_applies_to_both_parts(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bookings', ['classe' => $this->ifts->id, 'data' => '2026-11-30']))
            ->assertDontSee('Anna IFTS')
            ->assertSee('Carla IFTS');
    }

    public function test_dashboard_counts_headsets_at_home_today(): void
    {
        $stats = $this->actingAs($this->admin)->get(route('admin.dashboard'))->viewData('stats');

        $this->assertSame(1, $stats['atHome']);
    }
}
