<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use App\Support\WeekCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request, BookingSchedule $schedule): View
    {
        return view('calendar', [
            'calendar' => WeekCalendar::build($schedule, self::requestedWeek($request), $request->user(), SchoolClass::selectedFor($request)),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * The week asked for with ?settimana=YYYY-MM-DD, if any.
     */
    public static function requestedWeek(Request $request): ?CarbonImmutable
    {
        $request->validate(['settimana' => ['nullable', 'date_format:Y-m-d']]);

        return $request->filled('settimana') ? CarbonImmutable::parse($request->string('settimana')) : null;
    }
}
