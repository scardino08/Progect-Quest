<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Booking Window
    |--------------------------------------------------------------------------
    |
    | How many days ahead breaks can be scheduled and headsets taken home.
    |
    */

    'max_days_ahead' => (int) env('BOOKING_MAX_DAYS_AHEAD', 60),

    /*
    |--------------------------------------------------------------------------
    | Home Loans
    |--------------------------------------------------------------------------
    |
    | The longest a headset can be taken home, in days, pick-up and return
    | day included.
    |
    */

    'max_loan_days' => (int) env('BOOKING_MAX_LOAN_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Fair Booking
    |--------------------------------------------------------------------------
    |
    | To share the five headsets fairly, a student books one headset for
    | themselves, in at most one break per day.
    |
    */

    'breaks_per_day' => 1,

];
