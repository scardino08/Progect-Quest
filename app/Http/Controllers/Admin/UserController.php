<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::query()->withCount(['bookings' => fn ($query) => $query->upcoming()])->orderBy('name')->paginate(50),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Non puoi cambiare il tuo ruolo.');
        }

        if ($user->isConfiguredAdmin()) {
            return back()->with('error', "{$user->name} è amministratore perché indicato nel file .env (ADMIN_EMAILS).");
        }

        $user->forceFill(['is_admin' => $request->boolean('is_admin')])->save();

        return back()->with('status', $user->isAdmin()
            ? "{$user->name} ora è amministratore."
            : "{$user->name} non è più amministratore.");
    }
}
