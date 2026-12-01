<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHomeLoanRequest;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeLoanController extends Controller
{
    public function create(Request $request, BookingSchedule $schedule): View
    {
        return view('loans.create', [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'schoolClass' => SchoolClass::selectedFor($request),
            'today' => today(),
            'lastDate' => $schedule->lastBookableDate(),
            'maxDays' => (int) config('booking.max_loan_days'),
        ]);
    }

    /**
     * Lend a headset picked at random among the ones free for the whole period.
     */
    public function store(StoreHomeLoanRequest $request): RedirectResponse
    {
        $loan = DB::transaction(function () use ($request) {
            $headset = Headset::query()
                ->freeBetween($request->startDate(), $request->endDate())
                ->inRandomOrder()
                ->first();

            if (! $headset) {
                return null;
            }

            return HomeLoan::create([
                'user_id' => $request->user()->id,
                'school_class_id' => $request->schoolClass()->id,
                'headset_id' => $headset->id,
                'start_date' => $request->startDate(),
                'end_date' => $request->endDate(),
            ]);
        });

        if (! $loan) {
            return back()->withInput()->withErrors(['start_date' => 'Nel frattempo qualcun altro ha prenotato: riprova.']);
        }

        return redirect()->route('bookings.index')
            ->with('status', "Puoi portare a casa il {$loan->headset->name} {$loan->periodLabel()}.");
    }

    public function destroy(HomeLoan $homeLoan): RedirectResponse
    {
        Gate::authorize('delete', $homeLoan);

        $homeLoan->delete();

        return back()->with('status', 'Prestito annullato.');
    }
}
