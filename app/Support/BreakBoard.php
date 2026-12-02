<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Availability of the active headsets for a list of breaks.
 */
class BreakBoard
{
    /**
     * @param  Collection<int, array{session: BreakSession, free: int, mine: int, dayBooked: bool, booked: array<int, string>, bookers: array<int, array{name: string, headsets: array<int, string>}>}>  $items
     */
    public function __construct(
        public readonly Collection $items,
        public readonly int $total,
        public readonly bool $showsBookers,
    ) {}

    /**
     * @param  Collection<int, BreakSession>  $sessions
     */
    public static function build(Collection $sessions, ?User $user = null): self
    {
        $headsets = Headset::active()->orderBy('name')->pluck('name', 'id');
        $showsBookers = (bool) $user?->isAdmin();
        $dates = $sessions->map(fn (BreakSession $session) => $session->date->toDateString())->unique()->values();

        $bookings = $dates->isEmpty() ? collect() : Booking::query()
            ->where(fn ($query) => $dates->each(fn (string $date) => $query->orWhereDate('date', $date)))
            ->whereIn('headset_id', $headsets->keys())
            ->when($showsBookers, fn ($query) => $query->with('user:id,name'))
            ->get(['headset_id', 'user_id', 'date', 'slot', 'end'])
            ->groupBy(fn (Booking $booking) => $booking->date->toDateString());

        $loans = $dates->isEmpty() ? collect() : HomeLoan::query()
            ->outBetween(min($sessions->pluck('date')->all()), max($sessions->pluck('date')->all()))
            ->whereIn('headset_id', $headsets->keys())
            ->when($showsBookers, fn ($query) => $query->with('user:id,name'))
            ->get(['headset_id', 'user_id', 'start_date', 'end_date']);

        $items = $sessions->map(function (BreakSession $session) use ($bookings, $loans, $headsets, $user, $showsBookers) {
            // Bookings overlapping this break (any class) and headsets taken home that day.
            $taken = $bookings->get($session->date->toDateString(), collect())
                ->filter(fn (Booking $booking) => $booking->overlaps($session->start, $session->end))
                ->concat($loans->filter(fn (HomeLoan $loan) => $session->date->betweenIncluded($loan->start_date, $loan->end_date)))
                ->unique('headset_id');

            return [
                'session' => $session,
                'free' => $headsets->count() - $taken->count(),
                'mine' => $user ? $taken->where('user_id', $user->id)->count() : 0,
                // The user already has a break that day (one break per day each).
                'dayBooked' => $user && $bookings->get($session->date->toDateString(), collect())->contains('user_id', $user->id),
                'booked' => $headsets->only($taken->pluck('headset_id'))->values()->all(),
                'bookers' => $showsBookers ? self::bookers($taken, $headsets) : [],
            ];
        });

        return new self($items->values(), $headsets->count(), $showsBookers);
    }

    /**
     * The first break that still has a free headset.
     *
     * @return array{session: BreakSession, free: int, mine: int, dayBooked: bool, booked: array<int, string>, bookers: array<int, array{name: string, headsets: array<int, string>}>}|null
     */
    public function nextAvailable(): ?array
    {
        return $this->items->first(fn (array $item) => $item['free'] > 0 && ! $item['session']->hasStarted());
    }

    /**
     * Who booked the headsets of one break, with the headsets each person has.
     *
     * @param  Collection<int, Booking|HomeLoan>  $taken
     * @param  Collection<int, string>  $headsets
     * @return array<int, array{name: string, headsets: array<int, string>}>
     */
    protected static function bookers(Collection $taken, Collection $headsets): array
    {
        return $taken
            ->groupBy('user_id')
            ->map(fn (Collection $items) => [
                'name' => $items->first()->user->name,
                'headsets' => $items
                    ->sortBy(fn (Booking|HomeLoan $item) => $headsets->get($item->headset_id))
                    ->map(fn (Booking|HomeLoan $item) => $headsets->get($item->headset_id).($item instanceof HomeLoan ? ' (a casa)' : ''))
                    ->values()
                    ->all(),
            ])
            ->sortBy('name')
            ->values()
            ->all();
    }
}
