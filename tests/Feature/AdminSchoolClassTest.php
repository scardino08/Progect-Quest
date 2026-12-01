<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->actingAs($user)->post(route('admin.classes.store'), ['name' => '3A', 'breaks' => '09:00-09:15'])->assertForbidden();
    }

    public function test_admin_sees_the_classes_and_their_breaks(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('IFTS')
            ->assertSee('4B')
            ->assertSee("08:45-09:00\n09:45-10:00", false);
    }

    public function test_admin_can_add_a_class_with_its_breaks(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => ' 3A ', 'breaks' => "10:00 - 10:15\r\n\r\n09:00–09:15\n"])
            ->assertSessionHas('status', 'Classe 3A aggiunta.');

        $class = SchoolClass::firstWhere('name', '3A');
        foreach ([1, 2, 3, 4, 5] as $day) {
            $this->assertSame(['09:00', '10:00'], $class->slotsOn($day)->keys()->all());
        }
    }

    public function test_admin_can_set_different_breaks_for_each_day(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => '3A', 'breaks' => [
                1 => "10.00 / 10.15\n11.00 / 11.15\n12.00 / 12.15",
                2 => '9:45-10:00',
                3 => '',
            ]])
            ->assertSessionHasNoErrors();

        $class = SchoolClass::firstWhere('name', '3A');
        $this->assertSame([
            '10:00' => ['start' => '10:00', 'end' => '10:15'],
            '11:00' => ['start' => '11:00', 'end' => '11:15'],
            '12:00' => ['start' => '12:00', 'end' => '12:15'],
        ], $class->slotsOn(1)->all());
        $this->assertSame(['09:45'], $class->slotsOn(2)->keys()->all());
        $this->assertTrue($class->slotsOn(3)->isEmpty());
        $this->assertFalse($class->hasSameBreaksEveryDay());
    }

    public function test_a_class_needs_at_least_one_break(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => '3A', 'breaks' => [1 => '', 2 => '']])
            ->assertSessionHasErrors('breaks');
    }

    public function test_classes_page_has_one_box_per_day(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.classes.index'))
            ->assertSeeInOrder(['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì'])
            ->assertSee('name="breaks[1]"', false)
            ->assertSee("10:00-10:15\n11:00-11:15\n12:00-12:15", false);
    }

    public function test_admin_can_update_a_class(): void
    {
        $class = SchoolClass::first();

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), ['name' => '1B', 'breaks' => '08:50-09:05'])
            ->assertSessionHas('status');

        $class->refresh();
        $this->assertSame('1B', $class->name);
        $this->assertSame(['08:50'], $class->slotsOn(1)->keys()->all());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidBreaks(): array
    {
        return [
            'not a time' => ['dopo pranzo', '"dopo pranzo" non è una pausa valida'],
            'impossible time' => ['25:00-25:15', 'non è una pausa valida'],
            'ends before it starts' => ['10:15-10:00', 'finisce prima di iniziare'],
            'overlapping' => ["09:00-09:20\n09:15-09:30", 'si sovrappongono'],
        ];
    }

    #[DataProvider('invalidBreaks')]
    public function test_invalid_breaks_are_rejected(string $breaks, string $message): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => '3A', 'breaks' => $breaks])
            ->assertSessionHasErrors('breaks');

        $this->assertStringContainsString($message, session('errors')->first('breaks'));
        $this->assertDatabaseMissing('school_classes', ['name' => '3A']);
    }

    public function test_class_names_are_unique(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), ['name' => 'IFTS', 'breaks' => '09:00-09:15'])
            ->assertSessionHasErrors(['name' => 'Esiste già una classe con questo nome.']);
    }

    public function test_admin_can_delete_a_class_but_not_the_last_one(): void
    {
        $extra = SchoolClass::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $extra))->assertSessionHas('status');
        $this->assertModelMissing($extra);

        SchoolClass::where('name', '4B')->delete();
        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', SchoolClass::first()))->assertSessionHas('error', 'Deve restare almeno una classe.');
        $this->assertSame(1, SchoolClass::count());
    }
}
