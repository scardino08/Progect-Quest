<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\View\View;

class GameController extends Controller
{
    /**
     * The games that can be played on the headsets.
     */
    public function __invoke(): View
    {
        return view('games.index', [
            'games' => Game::query()->orderBy('name')->get(),
        ]);
    }
}
