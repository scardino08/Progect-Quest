<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CalendarController as BookingCalendarController;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use App\Support\WeekCalendar;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request, BookingSchedule $schedule): View
    {
        return view('admin.calendar', [
            'calendar' => WeekCalendar::build($schedule, BookingCalendarController::requestedWeek($request), $request->user(), SchoolClass::selectedFor($request)),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }
}
