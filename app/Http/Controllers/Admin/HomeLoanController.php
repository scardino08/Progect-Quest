<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeLoan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class HomeLoanController extends Controller
{
    /**
     * Mark the headset as brought back: from now on it can be booked again.
     */
    public function markReturned(HomeLoan $homeLoan): RedirectResponse
    {
        Gate::authorize('markReturned', $homeLoan);

        $homeLoan->forceFill(['returned_at' => now()])->save();

        return back()->with('status', "{$homeLoan->headset->name} segnato come restituito.");
    }
}
