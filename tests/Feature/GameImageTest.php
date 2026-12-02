<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GameImageTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    protected function picture(string $name = 'screenshot.jpg', string $mime = 'image/jpeg', int $kilobytes = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, $mime);
    }

    public function test_admin_can_add_a_game_with_a_picture(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), ['name' => 'Gioco con foto', 'models' => ['quest-3'], 'image' => $this->picture()])
            ->assertSessionHasNoErrors();

        $game = Game::firstWhere('name', 'Gioco con foto');
        $this->assertStringStartsWith('games/', $game->image_path);
        Storage::disk('public')->assertExists($game->image_path);
    }

    public function test_games_page_shows_the_picture_instead_of_the_coloured_cover(): void
    {
        $game = Game::firstWhere('name', 'Beat Saber');
        $this->actingAs($this->admin)->put(route('admin.games.update', $game), [
            'name' => $game->name, 'genre' => $game->genre, 'models' => $game->models, 'image' => $this->picture('beat.png', 'image/png'),
        ]);

        $game->refresh();
        $this->get(route('games.index'))
            ->assertSee('src="'.$game->imageUrl().'"', false)
            ->assertSee('alt="Beat Saber"', false);
    }

    public function test_a_new_picture_replaces_the_old_one(): void
    {
        $game = Game::factory()->create(['image_path' => $this->picture()->store('games', 'public')]);
        $old = $game->image_path;

        $this->actingAs($this->admin)->put(route('admin.games.update', $game), [
            'name' => $game->name, 'models' => $game->models, 'image' => $this->picture('nuova.webp', 'image/webp'),
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($game->fresh()->image_path);
    }

    public function test_saving_without_a_new_picture_keeps_the_current_one(): void
    {
        $game = Game::factory()->create(['image_path' => $this->picture()->store('games', 'public')]);

        $this->actingAs($this->admin)->put(route('admin.games.update', $game), ['name' => 'Nuovo nome', 'models' => $game->models]);

        $this->assertSame($game->image_path, $game->fresh()->image_path);
        Storage::disk('public')->assertExists($game->image_path);
    }

    public function test_admin_can_remove_the_picture(): void
    {
        $game = Game::factory()->create(['image_path' => $this->picture()->store('games', 'public')]);

        $this->actingAs($this->admin)->put(route('admin.games.update', $game), [
            'name' => $game->name, 'models' => $game->models, 'remove_image' => 1,
        ]);

        $this->assertNull($game->fresh()->image_path);
        Storage::disk('public')->assertMissing($game->image_path);
    }

    public function test_deleting_a_game_deletes_its_picture(): void
    {
        $game = Game::factory()->create(['image_path' => $this->picture()->store('games', 'public')]);

        $this->actingAs($this->admin)->delete(route('admin.games.destroy', $game));

        Storage::disk('public')->assertMissing($game->image_path);
    }

    public function test_only_small_pictures_are_accepted(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), ['name' => 'A', 'models' => ['quest-3'], 'image' => $this->picture('documento.pdf', 'application/pdf')])
            ->assertSessionHasErrors('image');

        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), ['name' => 'B', 'models' => ['quest-3'], 'image' => $this->picture(kilobytes: 5000)])
            ->assertSessionHasErrors(['image' => 'L\'immagine può pesare al massimo 4 MB.']);

        $this->assertDatabaseMissing('games', ['name' => 'A']);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_regular_users_cannot_upload_pictures(): void
    {
        $game = Game::first();

        $this->actingAs(User::factory()->create())
            ->put(route('admin.games.update', $game), ['name' => $game->name, 'models' => $game->models, 'image' => $this->picture()])
            ->assertForbidden();

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
