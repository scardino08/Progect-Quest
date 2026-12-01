<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-30 10:00:00');

        $this->admin = User::factory()->admin()->create();
    }

    public function test_regular_users_cannot_open_the_admin_area(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.bookings'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.headsets.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.users.update', $user), ['is_admin' => 1])->assertForbidden();

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_admin_link_is_only_shown_to_admins(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Amministrazione');
        $this->actingAs($this->admin)->get(route('home'))->assertSee('Amministrazione');
    }

    public function test_admin_sees_upcoming_bookings_of_everyone(): void
    {
        $user = User::factory()->create(['name' => 'Giulia Verdi']);
        Booking::factory()->for($user)->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-01']);
        Booking::factory()->create(['headset_id' => Headset::first()->id, 'date' => '2026-11-20']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Giulia Verdi')
            ->assertSee('(1)', false);
    }

    public function test_admin_can_filter_bookings_by_day(): void
    {
        Booking::factory()->for(User::factory()->create(['name' => 'Giulia Verdi']))->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-01']);
        Booking::factory()->for(User::factory()->create(['name' => 'Luca Neri']))->create(['headset_id' => Headset::first()->id, 'date' => '2026-12-02']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings', ['data' => '2026-12-02']))
            ->assertSee('Luca Neri')
            ->assertDontSee('Giulia Verdi');
    }

    public function test_admin_can_cancel_any_booking_even_if_started(): void
    {
        $booking = Booking::factory()->create(['headset_id' => Headset::first()->id, 'date' => '2026-11-30', 'slot' => '09:45']);

        $this->actingAs($this->admin)->delete(route('bookings.destroy', $booking))->assertRedirect();

        $this->assertModelMissing($booking);
    }

    public function test_admin_can_rename_and_disable_a_headset(): void
    {
        $headset = Headset::first();

        $this->actingAs($this->admin)
            ->put(route('admin.headsets.update', $headset), ['name' => 'Quest Aula 1', 'model' => 'quest-2', 'notes' => 'In riparazione'])
            ->assertSessionHas('status');

        $headset->refresh();
        $this->assertSame('Quest Aula 1', $headset->name);
        $this->assertSame('quest-2', $headset->model);
        $this->assertSame('In riparazione', $headset->notes);
        $this->assertFalse($headset->is_active);
    }

    public function test_admin_can_add_a_headset(): void
    {
        Headset::firstWhere('name', 'Meta Quest 2')->delete();

        $this->actingAs($this->admin)
            ->post(route('admin.headsets.store'), ['name' => 'Meta Quest 3 n. 5', 'model' => 'quest-3', 'is_active' => 1])
            ->assertSessionHas('status', 'Visore aggiunto.');

        $this->assertDatabaseHas('headsets', ['name' => 'Meta Quest 3 n. 5', 'model' => 'quest-3', 'is_active' => true]);
    }

    public function test_the_lab_has_at_most_five_headsets(): void
    {
        $this->assertSame(5, Headset::count());

        $this->actingAs($this->admin)
            ->get(route('admin.headsets.index'))
            ->assertOk()
            ->assertSee('5 visori su 5')
            ->assertDontSee('Aggiungi un visore');

        $this->actingAs($this->admin)
            ->post(route('admin.headsets.store'), ['name' => 'Meta Quest 3 n. 5', 'model' => 'quest-3', 'is_active' => 1])
            ->assertSessionHas('error');

        $this->assertSame(5, Headset::count());
    }

    public function test_headset_model_must_be_a_known_model(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.headsets.store'), ['name' => 'Visore strano', 'model' => 'quest-99'])
            ->assertSessionHasErrors('model');
    }

    public function test_seeded_headsets_have_their_model(): void
    {
        $this->assertSame(
            ['Meta Quest 2' => 'quest-2', 'Meta Quest 3 n. 1' => 'quest-3', 'Meta Quest 3 n. 2' => 'quest-3', 'Meta Quest 3 n. 3' => 'quest-3', 'Meta Quest 3 n. 4' => 'quest-3'],
            Headset::orderBy('name')->pluck('model', 'name')->all(),
        );
    }

    public function test_headset_name_is_required(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.headsets.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_promote_and_demote_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), ['is_admin' => 1]);
        $this->assertTrue($user->fresh()->is_admin);

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), ['is_admin' => 0]);
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), ['is_admin' => 0])
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_admin);
    }

    public function test_users_page_lists_users(): void
    {
        User::factory()->create(['name' => 'Paolo Gialli']);

        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSee('Paolo Gialli');
    }

    public function test_make_admin_command_promotes_an_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'prof.rossi@donboscosandona.it']);

        $this->artisan('app:make-admin', ['email' => 'Prof.Rossi@donboscosandona.it'])->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_make_admin_command_fails_for_unknown_email(): void
    {
        $this->artisan('app:make-admin', ['email' => 'nessuno@donboscosandona.it'])->assertFailed();
    }
}
