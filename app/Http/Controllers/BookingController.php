<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->upcoming()->with(['headset', 'schoolClass'])->get(),
            'loans' => $request->user()->homeLoans()->whereNull('returned_at')->orderBy('start_date')->with(['headset', 'schoolClass'])->get(),
        ]);
    }

    public function create(Request $request, BookingSchedule $schedule): View|RedirectResponse
    {
        $validated = $request->validate([
            'data' => ['required', 'date_format:Y-m-d'],
            'fascia' => ['required', 'string'],
        ]);

        $date = CarbonImmutable::parse($validated['data']);
        $slot = $validated['fascia'];
        $schoolClass = SchoolClass::selectedFor($request);
        $slots = $schoolClass?->slotsOn($date) ?? $schedule->slots();

        if (! $schoolClass || ! $schedule->isBookable($date, $slot, $slots)) {
            return redirect()
                ->route('calendar', ['settimana' => $schedule->weekStart($date)->toDateString()])
                ->with('error', 'Questa pausa non è prenotabile.');
        }

        $times = $slots->get($slot);

        return view('bookings.create', [
            'date' => $date,
            'slot' => $slot,
            'slotLabel' => "{$times['start']}–{$times['end']}",
            'schoolClass' => $schoolClass,
            'free' => Headset::query()->freeAt($date, $times['start'], $times['end'])->count(),
            'total' => Headset::active()->count(),
            'weekStart' => $schedule->weekStart($date),
        ]);
    }

    /**
     * Book the requested number of headsets, picking them at random
     * among the ones still free for that break.
     */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $headsets = DB::transaction(function () use ($request) {
                $headsets = Headset::query()
                    ->freeAt($request->bookingDate(), $request->slot(), $request->slotEnd())
                    ->inRandomOrder()
                    ->limit($request->quantity())
                    ->get();

                if ($headsets->count() < $request->quantity()) {
                    return null;
                }

                foreach ($headsets as $headset) {
                    Booking::create([
                        'user_id' => $request->user()->id,
                        'school_class_id' => $request->schoolClass()->id,
                        'headset_id' => $headset->id,
                        'date' => $request->bookingDate(),
                        'slot' => $request->slot(),
                        'end' => $request->slotEnd(),
                    ]);
                }

                return $headsets->sortBy('name')->values();
            });
        } catch (UniqueConstraintViolationException) {
            $headsets = null;
        }

        if ($headsets === null) {
            return back()->withErrors(['quantity' => 'Nel frattempo qualcun altro ha prenotato: riprova.']);
        }

        $names = $headsets->pluck('name')->join(', ', ' e ');

        return redirect()->route('bookings.index')
            ->with('status', $headsets->count() === 1 ? "Ti è stato assegnato il {$names}." : "Ti sono stati assegnati {$names}.");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Gate::authorize('delete', $booking);

        $booking->delete();

        return back()->with('status', 'Prenotazione annullata.');
    }
}
