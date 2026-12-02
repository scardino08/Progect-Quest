<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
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

    public function create(Request $request, BreakSession $breakSession): View|RedirectResponse
    {
        if ($breakSession->hasStarted()) {
            return redirect()->route('breaks.index')->with('error', 'Questa pausa è già iniziata.');
        }

        return view('bookings.create', [
            'session' => $breakSession->load('schoolClass'),
            'dayLimit' => StoreBookingRequest::dayLimitMessage($request->user(), $breakSession),
            'free' => Headset::query()->freeAt($breakSession->date, $breakSession->start, $breakSession->end)->count(),
            'total' => Headset::active()->count(),
        ]);
    }

    /**
     * Book one headset for the student, picked at random among the free ones.
     */
    public function store(StoreBookingRequest $request, BreakSession $breakSession): RedirectResponse
    {
        try {
            $result = DB::transaction(function () use ($request, $breakSession) {
                // Checked again here so that a double click cannot book twice.
                if ($message = StoreBookingRequest::dayLimitMessage($request->user(), $breakSession)) {
                    return $message;
                }

                $headset = Headset::query()
                    ->freeAt($breakSession->date, $breakSession->start, $breakSession->end)
                    ->inRandomOrder()
                    ->first();

                if (! $headset) {
                    return 'Nel frattempo qualcun altro ha prenotato l\'ultimo visore.';
                }

                Booking::create([
                    'user_id' => $request->user()->id,
                    'school_class_id' => $breakSession->school_class_id,
                    'break_session_id' => $breakSession->id,
                    'headset_id' => $headset->id,
                    'date' => $breakSession->date,
                    'slot' => $breakSession->start,
                    'end' => $breakSession->end,
                ]);

                return $headset;
            });
        } catch (UniqueConstraintViolationException) {
            $result = 'Nel frattempo qualcun altro ha prenotato: riprova.';
        }

        if (is_string($result)) {
            return back()->withErrors(['booking' => $result]);
        }

        return redirect()->route('bookings.index')->with('status', "Ti è stato assegnato il {$result->name}.");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Gate::authorize('delete', $booking);

        $booking->delete();

        return back()->with('status', 'Prenotazione annullata.');
    }
}
