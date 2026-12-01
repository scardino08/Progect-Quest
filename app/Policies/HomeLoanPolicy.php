<?php

namespace App\Policies;

use App\Models\HomeLoan;
use App\Models\User;

class HomeLoanPolicy
{
    /**
     * Users can cancel their own loan until the pick-up day;
     * administrators can cancel any loan.
     */
    public function delete(User $user, HomeLoan $homeLoan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $homeLoan->user_id === $user->id && ! $homeLoan->hasStarted();
    }

    /**
     * Only administrators mark a headset as brought back.
     */
    public function markReturned(User $user, HomeLoan $homeLoan): bool
    {
        return $user->isAdmin() && ! $homeLoan->isReturned();
    }
}
