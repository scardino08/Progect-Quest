<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     * Whether the email belongs to the school domain (AUTH_ALLOWED_EMAIL_DOMAIN):
     * exactly "name@domain", not a subdomain or a look-alike domain.
     */
    public static function isSchoolEmail(string $email): bool
    {
        $email = Str::lower(trim($email));
        $domain = Str::lower(config('auth.allowed_email_domain'));

        return substr_count($email, '@') === 1 && Str::after($email, '@') === $domain && Str::before($email, '@') !== '';
    }

    /**
     * The two kinds of users: the administrator books the breaks, the
     * student books the headsets.
     */
    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Amministratore' : 'Studente';
    }

    /**
     * Only the administrators (marked in the database or in ADMIN_EMAILS).
     */
    public function scopeAdmins(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('is_admin', true)
            ->when(config('auth.admin_emails'), fn (Builder $query, array $emails) => $query->orWhereIn(DB::raw('lower(email)'), $emails)));
    }

    /**
     * Only the students: everyone who is not an administrator.
     */
    public function scopeStudents(Builder $query): void
    {
        $query->where('is_admin', false)
            ->when(config('auth.admin_emails'), fn (Builder $query, array $emails) => $query->whereNotIn(DB::raw('lower(email)'), $emails));
    }

    /**
     * Whether the user is an administrator because of ADMIN_EMAILS.
     */
    public function isConfiguredAdmin(): bool
    {
        return in_array(strtolower($this->email), config('auth.admin_emails'), true);
    }
}
