<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Time Slots
    |--------------------------------------------------------------------------
    |
    | The lab day runs from "day_start" to "day_end" and is split into blocks
    | of "block_minutes". Each block ends with a break of "break_minutes",
    | and the headsets are booked for those breaks: with the defaults the
    | slots are 08:45-09:00, 09:45-10:00 ... 13:45-14:00. A slot is
    | identified by its start time, which is what gets stored on a booking.
    |
    */

    'day_start' => '08:00',

    'day_end' => '14:00',

    'block_minutes' => 60,

    'break_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | Bookable Days
    |--------------------------------------------------------------------------
    |
    | ISO-8601 days of the week on which headsets can be booked
    | (1 = Monday ... 7 = Sunday).
    |
    */

    'days' => [1, 2, 3, 4, 5],

    /*
    |--------------------------------------------------------------------------
    | Booking Window
    |--------------------------------------------------------------------------
    |
    | How many days ahead a booking can be made.
    |
    */

    'max_days_ahead' => (int) env('BOOKING_MAX_DAYS_AHEAD', 30),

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

];
