<?php

namespace App\Models;

use App\Support\BookingSchedule;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'headset_id', 'date', 'slot'])]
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

    public function slotLabel(): string
    {
        return app(BookingSchedule::class)->slotLabel($this->slot);
    }

    public function hasStarted(): bool
    {
        return app(BookingSchedule::class)->hasStarted($this->date, $this->slot);
    }
}
