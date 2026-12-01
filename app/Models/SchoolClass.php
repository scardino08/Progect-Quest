<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * A class of the school, with the breaks of its lab hours.
 */
#[Fillable(['name', 'breaks'])]
class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    /**
     * Session key that remembers the class chosen above the calendar.
     */
    public const SESSION_KEY = 'school_class_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'breaks' => 'array',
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
     * The breaks of each school day, keyed by ISO day of the week (1 = Monday).
     * A plain list of breaks means the same breaks every day.
     *
     * @return array<int, array<int, array{start: string, end: string}>>
     */
    public function breaksByDay(): array
    {
        $breaks = $this->breaks ?? [];
        $days = config('booking.days');

        if (array_is_list($breaks)) {
            return array_fill_keys($days, $breaks);
        }

        return collect($days)
            ->mapWithKeys(fn (int $day) => [$day => $breaks[$day] ?? $breaks[(string) $day] ?? []])
            ->all();
    }

    /**
     * The bookable breaks on the given day (date or ISO day number), keyed by start time.
     *
     * @return Collection<string, array{start: string, end: string}>
     */
    public function slotsOn(CarbonInterface|int $day): Collection
    {
        $dayNumber = $day instanceof CarbonInterface ? $day->dayOfWeekIso : $day;

        return collect($this->breaksByDay()[$dayNumber] ?? [])->sortBy('start')->keyBy('start');
    }

    /**
     * Every break of the week, keyed by start time.
     *
     * @return Collection<string, array{start: string, end: string}>
     */
    public function slots(): Collection
    {
        return collect($this->breaksByDay())->flatten(1)->sortBy('start')->keyBy('start');
    }

    /**
     * Whether every school day has the same breaks.
     */
    public function hasSameBreaksEveryDay(): bool
    {
        return collect($this->breaksByDay())->map(fn (array $breaks) => json_encode(collect($breaks)->sortBy('start')->values()))->unique()->count() <= 1;
    }

    /**
     * The class chosen with ?classe=<id>, otherwise the one remembered in the
     * session, otherwise the first class. The choice is remembered.
     */
    public static function selectedFor(Request $request): ?self
    {
        $class = null;

        if ($request->filled('classe')) {
            $class = static::find($request->integer('classe'));
        }

        $class ??= static::find($request->session()->get(self::SESSION_KEY))
            ?? static::query()->orderBy('name')->first();

        if ($class) {
            $request->session()->put(self::SESSION_KEY, $class->id);
        }

        return $class;
    }
}
