<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

/**
 * A class of the school. The admin schedules its breaks one by one.
 */
#[Fillable(['name', 'school_days'])]
class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    /**
     * Session key that remembers the class chosen by the visitor.
     */
    public const SESSION_KEY = 'school_class_id';

    /**
     * Days of the week a class can have lessons on, by ISO number.
     *
     * @var array<int, string>
     */
    public const WEEK_DAYS = [
        1 => 'lunedì',
        2 => 'martedì',
        3 => 'mercoledì',
        4 => 'giovedì',
        5 => 'venerdì',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'school_days' => 'array',
        ];
    }

    /**
     * ISO days of the week the class has lessons on (every weekday if not set).
     *
     * @return array<int, int>
     */
    public function schoolDays(): array
    {
        $days = array_map('intval', $this->school_days ?? []);
        sort($days);

        return $days ?: array_keys(self::WEEK_DAYS);
    }

    /**
     * Whether the class has lessons on the given day.
     */
    public function hasLessonsOn(CarbonInterface $date): bool
    {
        return in_array($date->isoWeekday(), $this->schoolDays(), true);
    }

    /**
     * The lesson days written out, e.g. "lunedì, martedì e mercoledì".
     */
    public function schoolDaysLabel(): string
    {
        $names = array_map(fn (int $day) => self::WEEK_DAYS[$day] ?? (string) $day, $this->schoolDays());
        $last = array_pop($names);

        return $names ? implode(', ', $names).' e '.$last : (string) $last;
    }

    /**
     * @return HasMany<BreakSession, $this>
     */
    public function breakSessions(): HasMany
    {
        return $this->hasMany(BreakSession::class);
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
