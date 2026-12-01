<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Headset;
use App\Models\HomeLoan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Ways the users can be listed, with their labels.
     *
     * @var array<string, string>
     */
    public const ORDERS = [
        'recenti' => 'Ultimi iscritti',
        'prenotazioni' => 'Più prenotazioni',
        'nome' => 'Nome',
    ];

    /**
     * The two kinds of users, used to filter the list.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        'tutti' => 'Tutti',
        'studenti' => 'Studenti',
        'amministratori' => 'Amministratori',
    ];

    /**
     * Who registered, how much they book and which Quest they use.
     */
    public function index(Request $request): View
    {
        $order = array_key_exists($request->string('ordine')->toString(), self::ORDERS)
            ? $request->string('ordine')->toString()
            : 'recenti';

        $role = array_key_exists($request->string('ruolo')->toString(), self::ROLES)
            ? $request->string('ruolo')->toString()
            : 'tutti';

        $users = User::query()
            ->withCount([
                'bookings',
                'bookings as upcoming_bookings_count' => fn ($query) => $query->upcoming(),
                'homeLoans',
            ])
            ->withMax('bookings as last_booking_date', 'date')
            ->when($role === 'studenti', fn ($query) => $query->students())
            ->when($role === 'amministratori', fn ($query) => $query->admins())
            ->when($order === 'recenti', fn ($query) => $query->latest()->orderByDesc('id'))
            ->when($order === 'prenotazioni', fn ($query) => $query->orderByDesc('bookings_count')->orderBy('name'))
            ->when($order === 'nome', fn ($query) => $query->orderBy('name'))
            ->paginate(50)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'order' => $order,
            'role' => $role,
            'studentsCount' => User::query()->students()->count(),
            'adminsCount' => User::query()->admins()->count(),
            'headsetUse' => $this->headsetUseFor($users->getCollection()->pluck('id')),
            'registeredThisWeek' => User::query()->where('created_at', '>=', now()->startOfWeek())->count(),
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

        return back()->with('status', "{$user->name} ora è ".strtolower($user->roleLabel()).'.');
    }

    /**
     * How many times each user had each headset model, counting breaks
     * booked in class and headsets taken home.
     *
     * @param  Collection<int, int>  $userIds
     * @return array<int, array<string, int>> model name => times, per user id
     */
    protected function headsetUseFor(Collection $userIds): array
    {
        $models = Headset::models();
        $use = [];

        foreach ([Booking::class, HomeLoan::class] as $modelClass) {
            $table = (new $modelClass)->getTable();

            $rows = $modelClass::query()
                ->join('headsets', 'headsets.id', '=', "{$table}.headset_id")
                ->whereIn("{$table}.user_id", $userIds)
                ->selectRaw("{$table}.user_id as user_id, headsets.model as model, count(*) as times")
                ->groupBy("{$table}.user_id", 'headsets.model')
                ->toBase()
                ->get();

            foreach ($rows as $row) {
                $name = $models[$row->model]['name'] ?? 'Modello non indicato';
                $use[$row->user_id][$name] = ($use[$row->user_id][$name] ?? 0) + (int) $row->times;
            }
        }

        foreach ($use as &$counts) {
            ksort($counts);
        }

        return $use;
    }
}
