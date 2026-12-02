<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\User;
use App\Support\BookingSchedule;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Days of history used for the usage of each headset.
     */
    public const USAGE_DAYS = 30;

    public function __invoke(BookingSchedule $schedule): View
    {
        $today = today();
        $weekStart = $schedule->weekStart();

        $todayBookings = Booking::query()
            ->with(['user', 'headset', 'schoolClass'])
            ->whereDate('date', $today)
            ->orderBy('slot')
            ->orderBy('end')
            ->get()
            ->groupBy(fn (Booking $booking) => $booking->slotLabel());

        $usage = Headset::query()
            ->withCount(['bookings as recent_bookings_count' => fn ($query) => $query->betweenDates($today->copy()->subDays(self::USAGE_DAYS - 1), $today)])
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', [
            'stats' => [
                'today' => $todayBookings->flatten()->count(),
                'week' => Booking::query()->betweenDates($weekStart, $weekStart->endOfWeek())->count(),
                'upcoming' => Booking::query()->whereDate('date', '>=', $today)->count(),
                'atHome' => HomeLoan::query()->outBetween($today, $today)->count(),
                'headsets' => $usage->where('is_active', true)->count(),
                'headsetsTotal' => $usage->count(),
                'students' => User::query()->students()->count(),
            ],
            'breaksToday' => BreakSession::query()->whereDate('date', $today)->count(),
            'todayBookings' => $todayBookings,
            'usage' => $usage,
            'usageMax' => max(1, (int) $usage->max('recent_bookings_count')),
            'newUsers' => User::query()->withCount('bookings')->latest()->orderByDesc('id')->take(6)->get(),
            'recentBookings' => $this->recentBookings(),
        ]);
    }

    /**
     * The latest bookings, newest first: the headsets one person took for
     * the same break are grouped together.
     *
     * @return Collection<int, Collection<int, Booking>>
     */
    protected function recentBookings(): Collection
    {
        return Booking::query()
            ->with(['user', 'headset', 'schoolClass'])
            ->latest()
            ->orderByDesc('id')
            ->take(40)
            ->get()
            ->groupBy(fn (Booking $booking) => $booking->user_id.'|'.$booking->date->toDateString().'|'.$booking->slot)
            ->take(8)
            ->map(fn (Collection $group) => $group->sortBy('headset.name')->values())
            ->values();
    }
}
