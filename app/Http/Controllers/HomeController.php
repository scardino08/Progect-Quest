<?php

namespace App\Http\Controllers;

use App\Models\Headset;
use App\Models\SchoolClass;
use App\Support\BreakBoard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * How many upcoming breaks the home page lists.
     */
    public const BREAKS_SHOWN = 6;

    public function __invoke(Request $request): View
    {
        $headsets = Headset::active()->orderBy('name')->get();
        $schoolClass = SchoolClass::selectedFor($request);
        $board = BreakBoard::build(BreakController::upcomingFor($schoolClass, 30), $request->user());

        return view('home', [
            'headsets' => $headsets,
            'models' => collect(Headset::models())
                ->map(fn (array $model, string $key) => [...$model, 'key' => $key, 'count' => $headsets->where('model', $key)->count()])
                ->filter(fn (array $model) => $model['count'] > 0),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'schoolClass' => $schoolClass,
            'board' => new BreakBoard($board->items->take(self::BREAKS_SHOWN), $board->total, $board->showsBookers),
            'hasMoreBreaks' => $board->items->count() > self::BREAKS_SHOWN,
            'nextFree' => $board->nextAvailable(),
        ]);
    }
}
