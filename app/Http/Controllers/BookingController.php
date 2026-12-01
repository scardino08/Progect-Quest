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

    public function create(BreakSession $breakSession): View|RedirectResponse
    {
        if ($breakSession->hasStarted()) {
            return redirect()->route('breaks.index')->with('error', 'Questa pausa è già iniziata.');
        }

        return view('bookings.create', [
            'session' => $breakSession->load('schoolClass'),
            'free' => Headset::query()->freeAt($breakSession->date, $breakSession->start, $breakSession->end)->count(),
            'total' => Headset::active()->count(),
        ]);
    }

    /**
     * Book the requested number of headsets for the break, picking them at
     * random among the ones still free.
     */
    public function store(StoreBookingRequest $request, BreakSession $breakSession): RedirectResponse
    {
        try {
            $headsets = DB::transaction(function () use ($request, $breakSession) {
                $headsets = Headset::query()
                    ->freeAt($breakSession->date, $breakSession->start, $breakSession->end)
                    ->inRandomOrder()
                    ->limit($request->quantity())
                    ->get();

                if ($headsets->count() < $request->quantity()) {
                    return null;
                }

                foreach ($headsets as $headset) {
                    Booking::create([
                        'user_id' => $request->user()->id,
                        'school_class_id' => $breakSession->school_class_id,
                        'break_session_id' => $breakSession->id,
                        'headset_id' => $headset->id,
                        'date' => $breakSession->date,
                        'slot' => $breakSession->start,
                        'end' => $breakSession->end,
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
