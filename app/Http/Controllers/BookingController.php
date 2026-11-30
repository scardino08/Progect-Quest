<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Headset;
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
            'bookings' => $request->user()->bookings()->upcoming()->with('headset')->get(),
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

        if (! $schedule->isBookable($date, $slot)) {
            return redirect()
                ->route('calendar', ['settimana' => $schedule->weekStart($date)->toDateString()])
                ->with('error', 'Questa fascia oraria non è prenotabile.');
        }

        $takenIds = Booking::query()
            ->whereDate('date', $date)
            ->where('slot', $slot)
            ->pluck('headset_id');

        return view('bookings.create', [
            'date' => $date,
            'slot' => $slot,
            'slotLabel' => $schedule->slotLabel($slot),
            'headsets' => Headset::active()->orderBy('name')->get(),
            'takenIds' => $takenIds,
            'weekStart' => $schedule->weekStart($date),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request) {
                foreach ($request->headsetIds() as $headsetId) {
                    Booking::create([
                        'user_id' => $request->user()->id,
                        'headset_id' => $headsetId,
                        'date' => $request->bookingDate(),
                        'slot' => $request->string('slot')->toString(),
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['headsets' => 'Uno dei visori scelti è appena stato prenotato da qualcun altro.']);
        }

        $count = count($request->headsetIds());

        return redirect()->route('bookings.index')
            ->with('status', $count === 1 ? 'Prenotazione confermata.' : "Prenotati {$count} visori.");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Gate::authorize('delete', $booking);

        $booking->delete();

        return back()->with('status', 'Prenotazione annullata.');
    }
}
