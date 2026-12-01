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

        $this->assertSame(
            [['start' => '09:00', 'end' => '09:15'], ['start' => '10:00', 'end' => '10:15']],
            SchoolClass::firstWhere('name', '3A')->breaks,
        );
    }

    public function test_admin_can_update_a_class(): void
    {
        $class = SchoolClass::first();

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), ['name' => '1B', 'breaks' => '08:50-09:05'])
            ->assertSessionHas('status');

        $class->refresh();
        $this->assertSame('1B', $class->name);
        $this->assertSame(['08:50'], $class->slots()->keys()->all());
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
