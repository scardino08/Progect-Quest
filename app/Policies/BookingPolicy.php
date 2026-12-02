<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Users can cancel their own bookings until the slot starts;
     * administrators can cancel any booking.
     */
    public function delete(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $booking->user_id === $user->id && ! $booking->hasStarted();
    }
}
