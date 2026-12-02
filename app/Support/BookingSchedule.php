<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Date rules shared by breaks and home loans.
 */
class BookingSchedule
{
    /**
     * The last day that can be booked from today.
     */
    public function lastBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(config('booking.max_days_ahead'));
    }

    /**
     * The Monday of the week containing the given date.
     */
    public function weekStart(?CarbonInterface $date = null): CarbonImmutable
    {
        return CarbonImmutable::parse($date ?? today())->startOfWeek(CarbonInterface::MONDAY);
    }
}
