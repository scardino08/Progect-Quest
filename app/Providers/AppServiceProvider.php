<?php

namespace App\Providers;

use App\Models\User;
use App\Support\BookingSchedule;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BookingSchedule::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // The admin books the breaks; the headsets are booked by the students.
        Gate::define('book-headsets', fn (User $user) => $user->isAdmin()
            ? Response::deny('Gli amministratori prenotano le pause: i visori li prenotano gli studenti.')
            : Response::allow());
    }
}
