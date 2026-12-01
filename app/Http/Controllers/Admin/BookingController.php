<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * One part per class, each split into breaks booked in class and
     * headsets taken home.
     */
    public function index(Request $request): View
    {
        $request->validate(['data' => ['nullable', 'date_format:Y-m-d']]);

        $schoolClass = SchoolClass::selectedFor($request);
        $date = $request->string('data')->toString();

        $bookings = Booking::query()
            ->with(['user', 'headset'])
            ->whereBelongsTo($schoolClass)
            ->when(
                $date !== '',
                fn ($query) => $query->whereDate('date', $date)->orderBy('slot'),
                fn ($query) => $query->upcoming(),
            )
            ->orderBy('headset_id')
            ->paginate(50)
            ->withQueryString();

        $loans = HomeLoan::query()
            ->with(['user', 'headset'])
            ->whereBelongsTo($schoolClass)
            ->whereNull('returned_at')
            ->when($date !== '', fn ($query) => $query->outBetween(Carbon::parse($date), Carbon::parse($date)))
            ->orderBy('start_date')
            ->orderBy('headset_id')
            ->get();

        return view('admin.bookings', [
            'classes' => SchoolClass::query()
                ->withCount([
                    'bookings' => fn ($query) => $query->whereDate('date', '>=', today()),
                    'homeLoans' => fn ($query) => $query->whereNull('returned_at'),
                ])
                ->orderBy('name')
                ->get(),
            'schoolClass' => $schoolClass,
            'bookings' => $bookings,
            'loans' => $loans,
            'date' => $date,
        ]);
    }
}
