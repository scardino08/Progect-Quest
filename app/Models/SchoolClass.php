<?php

namespace App\Models;

use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

/**
 * A class of the school. The admin schedules its breaks one by one.
 */
#[Fillable(['name'])]
class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    /**
     * Session key that remembers the class chosen by the visitor.
     */
    public const SESSION_KEY = 'school_class_id';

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
