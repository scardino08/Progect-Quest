<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\SchoolClass;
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
     * @param  array<string, array<string, array{free: int, mine: int, bookable: bool, label: string, booked: array<int, string>, bookers: array<int, array{name: string, headsets: array<int, string>}>}|null>>  $cells
     */
    public function __construct(
        public readonly CarbonImmutable $weekStart,
        public readonly Collection $days,
        public readonly Collection $slots,
        public readonly array $cells,
        public readonly int $total,
        public readonly bool $isCurrentWeek,
        public readonly bool $showsBookers = false,
        public readonly ?SchoolClass $schoolClass = null,
    ) {}

    /**
     * The week of the given date, showing the breaks of the given class
     * (the standard timetable when no class is given).
     */
    public static function build(BookingSchedule $schedule, ?CarbonImmutable $date = null, ?User $user = null, ?SchoolClass $schoolClass = null): self
    {
        $weekStart = $schedule->weekStart($date);
        $days = $schedule->daysOfWeek($weekStart);
        // Each day can have different breaks: the rows are all the breaks of the week.
        $slotsByDay = $days->mapWithKeys(fn (CarbonImmutable $day) => [
            $day->toDateString() => $schoolClass?->slotsOn($day) ?? $schedule->slots(),
        ]);
        $slots = $slotsByDay->flatMap(fn (Collection $daySlots) => $daySlots->all())->sortKeys();

        $headsets = Headset::active()->orderBy('name')->pluck('name', 'id');

        // Only administrators see who booked each headset.
        $showsBookers = (bool) $user?->isAdmin();

        $bookings = Booking::query()
            ->betweenDates($weekStart, $weekStart->endOfWeek())
            ->whereIn('headset_id', $headsets->keys())
            ->when($showsBookers, fn ($query) => $query->with('user:id,name'))
            ->get(['headset_id', 'user_id', 'date', 'slot', 'end'])
            ->groupBy(fn (Booking $booking) => $booking->date->toDateString());

        $loans = HomeLoan::query()
            ->outBetween($weekStart, $weekStart->endOfWeek())
            ->whereIn('headset_id', $headsets->keys())
            ->when($showsBookers, fn ($query) => $query->with('user:id,name'))
            ->get(['headset_id', 'user_id', 'start_date', 'end_date']);

        $cells = [];

        foreach ($days as $day) {
            $dayBookings = $bookings->get($day->toDateString(), collect());
            $dayLoans = $loans->filter(fn (HomeLoan $loan) => $day->betweenIncluded($loan->start_date, $loan->end_date));

            $daySlots = $slotsByDay->get($day->toDateString());

            foreach ($slots->keys() as $slot) {
                if (! $daySlots->has($slot)) {
                    // No break at this time on this day.
                    $cells[$day->toDateString()][$slot] = null;

                    continue;
                }

                $times = $daySlots->get($slot);

                // Any booking overlapping this break takes its headset, whatever the class.
                // Headsets taken home that day are away for every break.
                $cellBookings = $dayBookings
                    ->filter(fn (Booking $booking) => $booking->overlaps($times['start'], $times['end']))
                    ->concat($dayLoans)
                    ->unique('headset_id');

                $cells[$day->toDateString()][$slot] = [
                    'free' => $headsets->count() - $cellBookings->count(),
                    'mine' => $user ? $cellBookings->where('user_id', $user->id)->count() : 0,
                    'bookable' => $schedule->isBookable($day, $slot, $daySlots),
                    'label' => "{$times['start']}–{$times['end']}",
                    'booked' => $headsets->only($cellBookings->pluck('headset_id'))->values()->all(),
                    'bookers' => $showsBookers ? self::bookers($cellBookings, $headsets) : [],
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
            showsBookers: $showsBookers,
            schoolClass: $schoolClass,
        );
    }

    /**
     * Who booked the headsets of one slot, with the headsets each person booked.
     *
     * @param  Collection<int, Booking|HomeLoan>  $bookings
     * @param  Collection<int, string>  $headsets
     * @return array<int, array{name: string, headsets: array<int, string>}>
     */
    protected static function bookers(Collection $bookings, Collection $headsets): array
    {
        return $bookings
            ->groupBy('user_id')
            ->map(fn (Collection $userBookings) => [
                'name' => $userBookings->first()->user->name,
                'headsets' => $userBookings
                    ->sortBy(fn (Booking|HomeLoan $item) => $headsets->get($item->headset_id))
                    ->map(fn (Booking|HomeLoan $item) => $headsets->get($item->headset_id).($item instanceof HomeLoan ? ' (a casa)' : ''))
                    ->values()
                    ->all(),
            ])
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * The first slot of this week that can still be booked and has a free headset.
     *
     * @return array{date: CarbonImmutable, slot: string, label: string, free: int}|null
     */
    public function nextAvailable(): ?array
    {
        foreach ($this->days as $day) {
            foreach ($this->slots->keys() as $slot) {
                $cell = $this->cells[$day->toDateString()][$slot];

                if ($cell && $cell['bookable'] && $cell['free'] > 0) {
                    return ['date' => $day, 'slot' => $slot, 'label' => $cell['label'], 'free' => $cell['free']];
                }
            }
        }

        return null;
    }
}
