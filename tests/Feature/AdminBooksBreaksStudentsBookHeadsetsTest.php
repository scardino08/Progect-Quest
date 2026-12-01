<?php

namespace Tests\Feature;

use App\Models\BreakSession;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBooksBreaksStudentsBookHeadsetsTest extends TestCase
{
    use RefreshDatabase;

    protected BreakSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 30 November 2026, 09:00.
        $this->travelTo('2026-11-30 09:00:00');

        $this->session = BreakSession::factory()->create([
            'school_class_id' => SchoolClass::firstWhere('name', 'IFTS')->id,
            'date' => '2026-12-01',
            'start' => '10:00',
            'end' => '10:15',
        ]);
    }

    public function test_the_admin_books_breaks(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.breaks.store'), ['school_class_id' => $this->session->school_class_id, 'date' => '2026-12-01', 'times' => '11:00-11:15'])
            ->assertSessionHas('status', 'Prenotata 1 pausa per la IFTS il 1 dicembre.');

        $this->assertSame(2, BreakSession::count());
    }

    public function test_the_admin_cannot_book_headsets(): void
    {
        $admin = User::factory()->admin()->create();
        $message = 'Gli amministratori prenotano le pause: i visori li prenotano gli studenti.';

        $this->actingAs($admin)->get(route('bookings.create', $this->session))->assertForbidden()->assertSee($message);
        $this->actingAs($admin)->post(route('bookings.store', $this->session), ['quantity' => 1])->assertForbidden();
        $this->actingAs($admin)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('loans.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('loans.store'), ['classe' => $this->session->school_class_id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'])->assertForbidden();

        $this->assertSame(0, $this->session->bookings()->count());
    }

    public function test_the_admin_sees_the_breaks_without_booking_buttons(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('breaks.index', ['classe' => $this->session->school_class_id]))
            ->assertOk()
            ->assertSee('10:00–10:15')
            ->assertDontSee(route('bookings.create', $this->session))
            ->assertDontSee('Le mie prenotazioni');

        $this->get(route('home'))->assertSee('Prenota una pausa')->assertDontSee('Prenota un visore');
    }

    public function test_students_book_headsets(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('breaks.index', ['classe' => $this->session->school_class_id]))
            ->assertSee(route('bookings.create', $this->session))
            ->assertSee('Prenota un visore')
            ->assertSee('Le mie prenotazioni');

        $this->actingAs($student)
            ->post(route('bookings.store', $this->session), ['quantity' => 2])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->session->bookings()->count());
    }
}
