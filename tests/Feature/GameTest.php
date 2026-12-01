<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_has_games_instead_of_breaks(): void
    {
        $this->get(route('home'))->assertSee(route('games.index'))->assertSeeInOrder(['<nav', 'Giochi'], false);

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee(route('games.index'))
            ->assertDontSee('<a href="'.route('breaks.index').'" class="rounded-full', false);
    }

    public function test_games_page_lists_the_games_for_everyone(): void
    {
        Game::factory()->create(['name' => 'Beat Saber VR', 'description' => 'Ritmo e spade laser.', 'models' => ['quest-3']]);

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSee('Beat Saber VR')
            ->assertSee('Ritmo e spade laser.')
            ->assertSee('Meta Quest 3')
            ->assertDontSee('Meta Quest 2');
    }

    public function test_games_page_says_when_there_are_no_games(): void
    {
        $this->get(route('games.index'))->assertSee('Non ci sono ancora giochi');
    }

    public function test_breaks_page_is_still_reachable(): void
    {
        $this->get(route('breaks.index'))->assertOk();
    }

    public function test_regular_users_cannot_manage_games(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.games.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.games.store'), ['name' => 'X', 'models' => ['quest-3']])->assertForbidden();
    }

    public function test_admin_can_add_edit_and_delete_games(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.games.store'), ['name' => ' First Steps ', 'description' => 'Per iniziare.', 'models' => ['quest-2', 'quest-3']])
            ->assertSessionHas('status', 'First Steps aggiunto.');

        $game = Game::firstWhere('name', 'First Steps');
        $this->assertSame(['quest-2', 'quest-3'], $game->models);

        $this->actingAs($admin)
            ->put(route('admin.games.update', $game), ['name' => 'First Encounters', 'description' => '', 'models' => ['quest-3']])
            ->assertSessionHasNoErrors();
        $game->refresh();
        $this->assertSame(['First Encounters', null, ['quest-3']], [$game->name, $game->description, $game->models]);

        $this->actingAs($admin)->delete(route('admin.games.destroy', $game))->assertSessionHas('status');
        $this->assertModelMissing($game);
    }

    public function test_games_need_a_name_and_a_known_model(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.games.store'), ['name' => '', 'models' => []])->assertSessionHasErrors(['name', 'models']);
        $this->actingAs($admin)->post(route('admin.games.store'), ['name' => 'X', 'models' => ['quest-9']])->assertSessionHasErrors('models.0');
        $this->assertDatabaseCount('games', 0);
    }
}
