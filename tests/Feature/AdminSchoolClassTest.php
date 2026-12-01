<?php

namespace Tests\Feature;

use App\Models\BreakSession;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSchoolClassTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_regular_users_cannot_manage_classes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.classes.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.classes.store'), ['name' => '3A'])->assertForbidden();
    }

    public function test_admin_sees_the_classes(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSeeInOrder(['4B', 'IFTS']);
    }

    public function test_admin_can_add_a_class(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => ' 3A ', 'school_days' => ['5', '1', '1']])
            ->assertSessionHas('status', 'Classe 3A aggiunta.');

        $this->assertSame([1, 5], SchoolClass::firstWhere('name', '3A')->school_days);
    }

    public function test_ifts_has_lessons_monday_to_wednesday_and_4b_on_thursday_and_friday(): void
    {
        $this->assertSame([1, 2, 3], SchoolClass::firstWhere('name', 'IFTS')->schoolDays());
        $this->assertSame([4, 5], SchoolClass::firstWhere('name', '4B')->schoolDays());

        $this->actingAs($this->admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('name="school_days[]"', false);
    }

    public function test_a_class_needs_at_least_one_valid_lesson_day(): void
    {
        $class = SchoolClass::firstWhere('name', '4B');

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), ['name' => '4B'])
            ->assertSessionHasErrors(['school_days' => 'Scegli almeno un giorno di lezione.']);

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), ['name' => '4B', 'school_days' => [6]])
            ->assertSessionHasErrors('school_days.0');

        $this->assertSame([4, 5], $class->fresh()->schoolDays());
    }

    public function test_admin_can_rename_a_class(): void
    {
        $class = SchoolClass::firstWhere('name', '4B');

        $this->actingAs($this->admin)->put(route('admin.classes.update', $class), ['name' => '5B', 'school_days' => [3, 4]])->assertSessionHas('status');

        $this->assertSame('5B', $class->fresh()->name);
        $this->assertSame([3, 4], $class->fresh()->schoolDays());
    }

    public function test_class_names_are_unique(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => 'IFTS'])
            ->assertSessionHasErrors(['name' => 'Esiste già una classe con questo nome.']);
    }

    public function test_deleting_a_class_deletes_its_breaks_but_the_last_class_stays(): void
    {
        $extra = SchoolClass::factory()->create();
        $session = BreakSession::factory()->create(['school_class_id' => $extra->id]);

        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $extra))->assertSessionHas('status');
        $this->assertModelMissing($extra);
        $this->assertModelMissing($session);

        SchoolClass::where('name', '4B')->delete();
        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', SchoolClass::first()))->assertSessionHas('error', 'Deve restare almeno una classe.');
        $this->assertSame(1, SchoolClass::count());
    }
}
