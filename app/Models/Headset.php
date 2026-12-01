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
        $query->active()->whereDoesntHave(
            'bookings',
            fn (Builder $bookings) => $bookings->overlapping($date, $start, $end),
        );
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
