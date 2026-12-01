<?php

namespace App\Http\Controllers;

use App\Models\Headset;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use App\Support\WeekCalendar;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, BookingSchedule $schedule): View
    {
        $schoolClass = SchoolClass::selectedFor($request);
        $calendar = WeekCalendar::build($schedule, CalendarController::requestedWeek($request), $request->user(), $schoolClass);

        $thisWeek = $calendar->isCurrentWeek ? $calendar : WeekCalendar::build($schedule, schoolClass: $schoolClass);
        $nextFree = $thisWeek->nextAvailable()
            ?? WeekCalendar::build($schedule, $schedule->weekStart()->addWeek(), schoolClass: $schoolClass)->nextAvailable();

        $headsets = Headset::active()->orderBy('name')->get();

        return view('home', [
            'headsets' => $headsets,
            'models' => collect(Headset::models())
                ->map(fn (array $model, string $key) => [...$model, 'key' => $key, 'count' => $headsets->where('model', $key)->count()])
                ->filter(fn (array $model) => $model['count'] > 0),
            'calendar' => $calendar,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'nextFree' => $nextFree,
        ]);
    }
}
