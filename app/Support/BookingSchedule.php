<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The bookable calendar: which days and time slots can be booked.
 */
class BookingSchedule
{
    /**
     * The bookable slots of a day, keyed by start time: the break at the
     * end of every lab block, when the headsets are used.
     *
     * @return Collection<string, array{start: string, end: string}>
     */
    public function slots(): Collection
    {
        return $this->blocks()
            ->filter(fn (array $block) => $block['break'] !== $block['end'])
            ->mapWithKeys(fn (array $block) => [$block['break'] => ['start' => $block['break'], 'end' => $block['end']]]);
    }

    /**
     * @return Collection<string, array{start: string, break: string, end: string}>
     */
    protected function blocks(): Collection
    {
        $blockMinutes = (int) config('booking.block_minutes');
        $breakMinutes = (int) config('booking.break_minutes');
        $dayEnd = CarbonImmutable::createFromFormat('H:i', config('booking.day_end'));

        $blocks = collect();

        for ($start = CarbonImmutable::createFromFormat('H:i', config('booking.day_start')); $start->addMinutes($blockMinutes)->lte($dayEnd); $start = $start->addMinutes($blockMinutes)) {
            $blocks->put($start->format('H:i'), [
                'start' => $start->format('H:i'),
                'break' => $start->addMinutes($blockMinutes - $breakMinutes)->format('H:i'),
                'end' => $start->addMinutes($blockMinutes)->format('H:i'),
            ]);
        }

        return $blocks;
    }

    public function hasSlot(string $slot): bool
    {
        return $this->slots()->has($slot);
    }

    public function slotLabel(string $slot): string
    {
        $times = $this->slots()->get($slot);

        return $times ? "{$times['start']}–{$times['end']}" : $slot;
    }

    public function isBookableDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, config('booking.days'), true);
    }

    public function lastBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(config('booking.max_days_ahead'));
    }

    public function hasStarted(CarbonInterface $date, string $slot): bool
    {
        return CarbonImmutable::parse($date->toDateString().' '.$slot)->lte(now());
    }

    /**
     * Whether a new booking can be made for this date and slot. The slot must
     * be one of the given breaks, by default the standard timetable.
     *
     * @param  Collection<string, array{start: string, end: string}>|null  $slots
     */
    public function isBookable(CarbonInterface $date, string $slot, ?Collection $slots = null): bool
    {
        return ($slots ?? $this->slots())->has($slot)
            && $this->isBookableDay($date)
            && ! $this->hasStarted($date, $slot)
            && $date->lte($this->lastBookableDate());
    }

    /**
     * The Monday of the week containing the given date.
     */
    public function weekStart(?CarbonInterface $date = null): CarbonImmutable
    {
        return CarbonImmutable::parse($date ?? today())->startOfWeek(CarbonInterface::MONDAY);
    }

    /**
     * The bookable days of the week starting on the given Monday.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function daysOfWeek(CarbonImmutable $weekStart): Collection
    {
        return collect(range(0, 6))
            ->map(fn (int $offset) => $weekStart->addDays($offset))
            ->filter(fn (CarbonImmutable $day) => $this->isBookableDay($day))
            ->values();
    }
}
