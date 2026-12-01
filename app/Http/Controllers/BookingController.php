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

        return view('bookings.create', [
            'date' => $date,
            'slot' => $slot,
            'slotLabel' => $schedule->slotLabel($slot),
            'free' => Headset::query()->freeAt($date, $slot)->count(),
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
                    ->freeAt($request->bookingDate(), $request->slot())
                    ->inRandomOrder()
                    ->limit($request->quantity())
                    ->get();

                if ($headsets->count() < $request->quantity()) {
                    return null;
                }

                foreach ($headsets as $headset) {
                    Booking::create([
                        'user_id' => $request->user()->id,
                        'headset_id' => $headset->id,
                        'date' => $request->bookingDate(),
                        'slot' => $request->slot(),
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
