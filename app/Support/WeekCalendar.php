<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Availability of the active headsets for each slot of one week.
 */
class WeekCalendar
{
    /**
     * @param  Collection<int, CarbonImmutable>  $days
     * @param  Collection<string, array{start: string, end: string}>  $slots
     * @param  array<string, array<string, array{free: int, mine: int, bookable: bool, booked: array<int, string>}>>  $cells
     */
    public function __construct(
        public readonly CarbonImmutable $weekStart,
        public readonly Collection $days,
        public readonly Collection $slots,
        public readonly array $cells,
        public readonly int $total,
        public readonly bool $isCurrentWeek,
    ) {}

    public static function build(BookingSchedule $schedule, ?CarbonImmutable $date = null, ?User $user = null): self
    {
        $weekStart = $schedule->weekStart($date);
        $days = $schedule->daysOfWeek($weekStart);
        $slots = $schedule->slots();

        $headsets = Headset::active()->orderBy('name')->pluck('name', 'id');

        $bookings = Booking::query()
            ->whereBetween('date', [$weekStart->toDateString(), $weekStart->endOfWeek()->toDateString()])
            ->whereIn('headset_id', $headsets->keys())
            ->get(['headset_id', 'user_id', 'date', 'slot'])
            ->groupBy(fn (Booking $booking) => $booking->date->toDateString().'|'.$booking->slot);

        $cells = [];

        foreach ($days as $day) {
            foreach ($slots->keys() as $slot) {
                $cellBookings = $bookings->get($day->toDateString().'|'.$slot, collect());

                $cells[$day->toDateString()][$slot] = [
                    'free' => $headsets->count() - $cellBookings->count(),
                    'mine' => $user ? $cellBookings->where('user_id', $user->id)->count() : 0,
                    'bookable' => $schedule->isBookable($day, $slot),
                    'booked' => $headsets->only($cellBookings->pluck('headset_id'))->values()->all(),
                ];
            }
        }

        return new self(
            weekStart: $weekStart,
            days: $days,
            slots: $slots,
            cells: $cells,
            total: $headsets->count(),
            isCurrentWeek: $weekStart->equalTo($schedule->weekStart()),
        );
    }

    /**
     * The first slot of this week that can still be booked and has a free headset.
     *
     * @return array{date: CarbonImmutable, slot: string, label: string, free: int}|null
     */
    public function nextAvailable(): ?array
    {
        foreach ($this->days as $day) {
            foreach ($this->slots as $slot => $times) {
                $cell = $this->cells[$day->toDateString()][$slot];

                if ($cell['bookable'] && $cell['free'] > 0) {
                    return ['date' => $day, 'slot' => $slot, 'label' => "{$times['start']}–{$times['end']}", 'free' => $cell['free']];
                }
            }
        }

        return null;
    }
}
