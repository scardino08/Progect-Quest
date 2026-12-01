<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'school_class_id', 'break_session_id', 'headset_id', 'date', 'slot', 'end'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<BreakSession, $this>
     */
    public function breakSession(): BelongsTo
    {
        return $this->belongsTo(BreakSession::class);
    }

    /**
     * @return BelongsTo<Headset, $this>
     */
    public function headset(): BelongsTo
    {
        return $this->belongsTo(Headset::class);
    }

    /**
     * Bookings whose slot has not started yet, today included.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereDate('date', '>=', today())->orderBy('date')->orderBy('slot');
    }

    /**
     * Bookings from the first to the last day, both included.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeBetweenDates(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
    }

    /**
     * Bookings on the given day whose time overlaps start-end.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $date, string $start, string $end): void
    {
        $query->whereDate('date', $date)->where('slot', '<', $end)->where('end', '>', $start);
    }

    /**
     * Whether the booking overlaps the given time on its own day.
     */
    public function overlaps(string $start, string $end): bool
    {
        return $this->slot < $end && $this->end > $start;
    }

    public function slotLabel(): string
    {
        return "{$this->slot}–{$this->end}";
    }

    public function hasStarted(): bool
    {
        return CarbonImmutable::parse($this->date->toDateString().' '.$this->slot)->lte(now());
    }
}
