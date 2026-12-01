<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['data' => ['nullable', 'date_format:Y-m-d']]);

        $bookings = Booking::query()
            ->with(['user', 'headset', 'schoolClass'])
            ->when(
                $request->filled('data'),
                fn ($query) => $query->whereDate('date', $request->string('data')->toString())->orderBy('slot'),
                fn ($query) => $query->upcoming(),
            )
            ->orderBy('headset_id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.bookings', [
            'bookings' => $bookings,
            'date' => $request->string('data')->toString(),
        ]);
    }
}
