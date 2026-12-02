<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\HeadsetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'model', 'notes', 'is_active'])]
class Headset extends Model
{
    /** @use HasFactory<HeadsetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<HomeLoan, $this>
     */
    public function homeLoans(): HasMany
    {
        return $this->hasMany(HomeLoan::class);
    }

    /**
     * @param  Builder<Headset>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Active headsets that nobody has booked at any time between start and end.
     *
     * @param  Builder<Headset>  $query
     */
    public function scopeFreeAt(Builder $query, CarbonInterface $date, string $start, string $end): void
    {
        $query->active()
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $bookings->overlapping($date, $start, $end))
            ->whereDoesntHave('homeLoans', fn (Builder $loans) => $loans->outBetween($date, $date));
    }

    /**
     * Active headsets with no break booked and not taken home on any day
     * between the two dates, both included.
     *
     * @param  Builder<Headset>  $query
     */
    public function scopeFreeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->active()
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $bookings->betweenDates($from, $to))
            ->whereDoesntHave('homeLoans', fn (Builder $loans) => $loans->outBetween($from, $to));
    }

    /**
     * The headset models the lab can own, keyed by the value stored in "model".
     *
     * @return array<string, array{name: string, description: string, specs: array<int, string>}>
     */
    public static function models(): array
    {
        return config('headsets.models');
    }
}
