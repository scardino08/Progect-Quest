<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'google_id', 'avatar', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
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
     * Whether the user can open the admin area: marked as admin in the
     * database or listed in ADMIN_EMAILS.
     */
    public function isAdmin(): bool
    {
        return $this->is_admin || $this->isConfiguredAdmin();
    }

    /**
     * Whether the user is an administrator because of ADMIN_EMAILS.
     */
    public function isConfiguredAdmin(): bool
    {
        return in_array(strtolower($this->email), config('auth.admin_emails'), true);
    }
}
