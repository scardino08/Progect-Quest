<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveGameRequest;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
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
        $game = Game::create($request->gameData());

        return back()->with('status', "{$game->name} aggiunto.");
    }

    public function update(SaveGameRequest $request, Game $game): RedirectResponse
    {
        $game->update($request->gameData());

        return back()->with('status', "{$game->name} aggiornato.");
    }

    public function destroy(Game $game): RedirectResponse
    {
        $game->delete();

        return back()->with('status', "{$game->name} eliminato.");
    }
}
