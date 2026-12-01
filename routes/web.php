<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BreakController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HomeLoanController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/pause', BreakController::class)->name('breaks.index');
Route::get('/giochi', GameController::class)->name('games.index');

Route::middleware('guest')->group(function () {
    Route::get('/accedi', [LoginController::class, 'create'])->name('login');
    Route::post('/accedi', [LoginController::class, 'store']);

    Route::get('/registrati', [RegisterController::class, 'create'])->name('register');
    Route::post('/registrati', [RegisterController::class, 'store']);

    // Google login, switched on with GOOGLE_LOGIN_ENABLED=true.
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/esci', [LoginController::class, 'destroy'])->name('logout');

    // Booking headsets is for students: the admin books the breaks.
    Route::middleware('can:book-headsets')->group(function () {
        Route::get('/prenotazioni', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/prenota/{breakSession}', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/prenota/{breakSession}', [BookingController::class, 'store'])->name('bookings.store');

        Route::get('/porta-a-casa', [HomeLoanController::class, 'create'])->name('loans.create');
        Route::post('/porta-a-casa', [HomeLoanController::class, 'store'])->name('loans.store');
    });

    Route::delete('/prenotazioni/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');

    Route::delete('/prestiti/{homeLoan}', [HomeLoanController::class, 'destroy'])->name('loans.destroy');

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/pause', [Admin\BreakSessionController::class, 'index'])->name('breaks.index');
        Route::post('/pause', [Admin\BreakSessionController::class, 'store'])->name('breaks.store');
        Route::delete('/pause/{breakSession}', [Admin\BreakSessionController::class, 'destroy'])->name('breaks.destroy');

        Route::get('/prenotazioni', [Admin\BookingController::class, 'index'])->name('bookings');
        Route::patch('/prestiti/{homeLoan}/restituito', [Admin\HomeLoanController::class, 'markReturned'])->name('loans.returned');

        Route::get('/giochi', [Admin\GameController::class, 'index'])->name('games.index');
        Route::post('/giochi', [Admin\GameController::class, 'store'])->name('games.store');
        Route::put('/giochi/{game}', [Admin\GameController::class, 'update'])->name('games.update');
        Route::delete('/giochi/{game}', [Admin\GameController::class, 'destroy'])->name('games.destroy');

        Route::get('/classi', [Admin\SchoolClassController::class, 'index'])->name('classes.index');
        Route::post('/classi', [Admin\SchoolClassController::class, 'store'])->name('classes.store');
        Route::put('/classi/{schoolClass}', [Admin\SchoolClassController::class, 'update'])->name('classes.update');
        Route::delete('/classi/{schoolClass}', [Admin\SchoolClassController::class, 'destroy'])->name('classes.destroy');

        Route::get('/visori', [Admin\HeadsetController::class, 'index'])->name('headsets.index');
        Route::post('/visori', [Admin\HeadsetController::class, 'store'])->name('headsets.store');
        Route::put('/visori/{headset}', [Admin\HeadsetController::class, 'update'])->name('headsets.update');

        Route::get('/utenti', [Admin\UserController::class, 'index'])->name('users.index');
        Route::put('/utenti/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    });
});
