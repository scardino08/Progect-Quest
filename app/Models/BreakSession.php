<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BreakSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A break chosen by the admin, when a class can book the headsets.
 */
#[Fillable(['school_class_id', 'date', 'start', 'end'])]
class BreakSession extends Model
{
    /** @use HasFactory<BreakSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Breaks that have not started yet, soonest first.
     *
     * @param  Builder<BreakSession>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $now = now();

        $query->where(fn (Builder $query) => $query
            ->whereDate('date', '>', $now)
            ->orWhere(fn (Builder $query) => $query->whereDate('date', $now)->where('start', '>', $now->format('H:i'))))
            ->orderBy('date')
            ->orderBy('start');
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date->toDateString().' '.$this->start);
    }

    public function hasStarted(): bool
    {
        return $this->startsAt()->lte(now());
    }

    public function label(): string
    {
        return "{$this->start}–{$this->end}";
    }
}
