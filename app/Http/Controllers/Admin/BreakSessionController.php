<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBreakSessionRequest;
use App\Models\BreakSession;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use App\Support\BreakBoard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BreakSessionController extends Controller
{
    /**
     * The breaks scheduled from today on, with who booked them.
     */
    public function index(Request $request, BookingSchedule $schedule): View
    {
        $sessions = BreakSession::query()
            ->with('schoolClass')
            ->withCount('bookings')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('start')
            ->get();

        $classes = SchoolClass::query()->orderBy('name')->get();

        return view('admin.breaks', [
            'classes' => $classes,
            'selectedClass' => SchoolClass::selectedFor($request),
            'board' => BreakBoard::build($sessions, $request->user()),
            'calendar' => [
                'min' => today()->toDateString(),
                'max' => $schedule->lastBookableDate()->toDateString(),
                'schoolDays' => $classes->mapWithKeys(fn (SchoolClass $class) => [$class->id => $class->schoolDays()])->all(),
                'breakDays' => $sessions
                    ->groupBy('school_class_id')
                    ->map(fn ($classSessions) => $classSessions->countBy(fn (BreakSession $session) => $session->date->toDateString()))
                    ->all(),
            ],
        ]);
    }

    public function store(StoreBreakSessionRequest $request): RedirectResponse
    {
        foreach ($request->breaks() as $break) {
            BreakSession::create([
                'school_class_id' => $request->integer('school_class_id'),
                'date' => $request->sessionDate(),
                ...$break,
            ]);
        }

        $count = count($request->breaks());
        $class = SchoolClass::find($request->integer('school_class_id'));

        return back()->with('status', ($count === 1 ? 'Prenotata 1 pausa' : "Prenotate {$count} pause")." per la {$class->name} il ".$request->sessionDate()->translatedFormat('j F').'.');
    }

    /**
     * Remove a break together with its bookings.
     */
    public function destroy(BreakSession $breakSession): RedirectResponse
    {
        $count = $breakSession->bookings()->count();

        $breakSession->delete();

        return back()->with('status', $count > 0
            ? "Pausa eliminata, con {$count} ".($count === 1 ? 'prenotazione' : 'prenotazioni').'.'
            : 'Pausa eliminata.');
    }
}
