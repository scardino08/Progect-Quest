<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\HomeLoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A headset taken home from the first to the last day, both included.
 */
#[Fillable(['user_id', 'school_class_id', 'headset_id', 'start_date', 'end_date'])]
class HomeLoan extends Model
{
    /** @use HasFactory<HomeLoanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'returned_at' => 'datetime',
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
     * @return BelongsTo<Headset, $this>
     */
    public function headset(): BelongsTo
    {
        return $this->belongsTo(Headset::class);
    }

    /**
     * Loans not yet returned that keep the headset away on some day between
     * the two dates, both included.
     *
     * @param  Builder<HomeLoan>  $query
     */
    public function scopeOutBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereNull('returned_at')
            ->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from);
    }

    /**
     * Loans that are not over yet: still to start, or still out.
     *
     * @param  Builder<HomeLoan>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('returned_at')->whereDate('end_date', '>=', today())->orderBy('start_date');
    }

    public function hasStarted(): bool
    {
        return $this->start_date->lte(today());
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    /**
     * Whether the headset should have come back already.
     */
    public function isOverdue(): bool
    {
        return ! $this->isReturned() && $this->end_date->lt(today());
    }

    public function periodLabel(): string
    {
        return $this->start_date->isSameDay($this->end_date)
            ? $this->start_date->translatedFormat('j F')
            : 'dal '.$this->start_date->translatedFormat('j F').' al '.$this->end_date->translatedFormat('j F');
    }
}
