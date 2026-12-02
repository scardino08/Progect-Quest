<?php

namespace App\Http\Controllers;

use App\Models\BreakSession;
use App\Models\SchoolClass;
use App\Support\BreakBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BreakController extends Controller
{
    /**
     * The upcoming breaks of the chosen class.
     */
    public function __invoke(Request $request): View
    {
        $schoolClass = SchoolClass::selectedFor($request);

        return view('breaks.index', [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'schoolClass' => $schoolClass,
            'board' => BreakBoard::build(self::upcomingFor($schoolClass), $request->user()),
        ]);
    }

    /**
     * @return Collection<int, BreakSession>
     */
    public static function upcomingFor(?SchoolClass $schoolClass, ?int $limit = null): Collection
    {
        if (! $schoolClass) {
            return collect();
        }

        return $schoolClass->breakSessions()->upcoming()->when($limit, fn ($query) => $query->limit($limit))->get();
    }
}
