<?php

namespace App\Models;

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
     * The bookable breaks of the class, keyed by start time.
     *
     * @return Collection<string, array{start: string, end: string}>
     */
    public function slots(): Collection
    {
        return collect($this->breaks)->sortBy('start')->keyBy('start');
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
