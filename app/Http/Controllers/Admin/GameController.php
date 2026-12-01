<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveGameRequest;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        return view('admin.games', [
            'games' => Game::query()->orderBy('name')->get(),
        ]);
    }

    public function store(SaveGameRequest $request): RedirectResponse
    {
        $game = new Game($request->gameData());
        $this->saveImage($request, $game);
        $game->save();

        return back()->with('status', "{$game->name} aggiunto.");
    }

    public function update(SaveGameRequest $request, Game $game): RedirectResponse
    {
        $game->fill($request->gameData());
        $this->saveImage($request, $game);
        $game->save();

        return back()->with('status', "{$game->name} aggiornato.");
    }

    public function destroy(Game $game): RedirectResponse
    {
        $this->deleteImage($game);
        $game->delete();

        return back()->with('status', "{$game->name} eliminato.");
    }

    /**
     * Store a newly uploaded picture, or remove the current one when asked.
     */
    protected function saveImage(SaveGameRequest $request, Game $game): void
    {
        if ($request->hasFile('image')) {
            $this->deleteImage($game);
            $game->image_path = $request->file('image')->store('games', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($game);
            $game->image_path = null;
        }
    }

    protected function deleteImage(Game $game): void
    {
        if ($game->image_path) {
            Storage::disk('public')->delete($game->image_path);
        }
    }
}
