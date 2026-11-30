<?php

namespace App\Http\Controllers;

use App\Models\Headset;
use App\Support\BookingSchedule;
use App\Support\WeekCalendar;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, BookingSchedule $schedule): View
    {
        return view('home', [
            'headsets' => Headset::active()->orderBy('name')->get(),
            'calendar' => WeekCalendar::build($schedule, CalendarController::requestedWeek($request), $request->user()),
        ]);
    }
}
