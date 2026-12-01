<x-layouts.admin title="Utenti">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <p class="text-ink/60 dark:text-white/60">
            {{ $users->total() === 1 ? '1 utente registrato' : $users->total().' utenti registrati' }},
            {{ $registeredThisWeek === 1 ? '1 nuovo' : $registeredThisWeek.' nuovi' }} questa settimana.
        </p>

        <nav class="flex flex-wrap gap-2 text-sm" aria-label="Ordina gli utenti">
            @foreach (\App\Http\Controllers\Admin\UserController::ORDERS as $key => $label)
                <a href="{{ route('admin.users.index', ['ordine' => $key]) }}" @if ($order === $key) aria-current="true" @endif @class([
                    'rounded-md border px-3 py-1.5 font-bold transition',
                    'border-black bg-marker text-black dark:border-marker' => $order === $key,
                    'border-ink/20 hover:border-iris dark:border-white/20' => $order !== $key,
                ])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="card mt-4 overflow-x-auto">
        <table class="w-full min-w-[860px] text-sm">
            <thead class="border-b border-ink/10 text-left text-ink/50 dark:border-white/10 dark:text-white/50">
                <tr>
                    <th class="p-3 font-medium">Utente</th>
                    <th class="p-3 font-medium">Registrato</th>
                    <th class="p-3 font-medium">Prenotazioni</th>
                    <th class="p-3 font-medium">Quest usati</th>
                    <th class="p-3 font-medium">Ruolo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink/5 dark:divide-white/5">
                @foreach ($users as $user)
                    @php($used = $headsetUse[$user->id] ?? [])
                    <tr class="align-top">
                        <td class="p-3">
                            <span class="font-bold">{{ $user->name }}</span>
                            <span class="block text-xs text-ink/50 dark:text-white/50">{{ $user->email }}</span>
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            @if ($user->created_at)
                                <time datetime="{{ $user->created_at->toIso8601String() }}" title="{{ $user->created_at->translatedFormat('j F Y, H:i') }}">
                                    {{ $user->created_at->isToday() ? 'Oggi, '.$user->created_at->format('H:i') : $user->created_at->translatedFormat('j M Y') }}
                                </time>
                            @else
                                <span class="text-ink/50 dark:text-white/50">Non indicato</span>
                            @endif
                            <span class="block text-xs text-ink/50 dark:text-white/50">{{ $user->google_id ? 'Con Google' : 'Con email e password' }}</span>
                        </td>
                        <td class="p-3">
                            @if ($user->bookings_count === 0 && $user->home_loans_count === 0)
                                <span class="text-ink/50 dark:text-white/50">Nessuna</span>
                            @else
                                <span class="font-bold tabular-nums">{{ $user->bookings_count }}</span> in classe
                                @if ($user->upcoming_bookings_count > 0)
                                    <span class="text-ink/60 dark:text-white/60">({{ $user->upcoming_bookings_count }} in programma)</span>
                                @endif
                                @if ($user->home_loans_count > 0)
                                    <span class="block"><span class="font-bold tabular-nums">{{ $user->home_loans_count }}</span> a casa</span>
                                @endif
                                @if ($user->last_booking_date)
                                    <span class="block text-xs text-ink/50 dark:text-white/50">Ultima pausa: {{ \Illuminate\Support\Carbon::parse($user->last_booking_date)->translatedFormat('j M Y') }}</span>
                                @endif
                            @endif
                        </td>
                        <td class="p-3">
                            @if ($used)
                                <ul class="flex flex-wrap gap-1.5">
                                    @foreach ($used as $modelName => $times)
                                        <li class="rounded-sm border border-ink/15 px-2 py-0.5 text-xs whitespace-nowrap dark:border-white/15">
                                            <span class="font-bold">{{ $modelName }}</span>
                                            <span class="tabular-nums text-ink/60 dark:text-white/60">{{ $times === 1 ? '1 volta' : $times.' volte' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-ink/50 dark:text-white/50">Nessuno</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if ($user->is(auth()->user()))
                                <span class="text-ink/50 dark:text-white/50">Amministratore (tu)</span>
                            @elseif ($user->isConfiguredAdmin())
                                <span class="text-ink/50 dark:text-white/50">Amministratore (indicato nel file .env)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="is_admin" value="{{ $user->is_admin ? 0 : 1 }}">
                                    <span>{{ $user->is_admin ? 'Amministratore' : 'Utente' }}</span>
                                    <button type="submit" class="btn-secondary py-1">
                                        {{ $user->is_admin ? 'Togli amministratore' : 'Rendi amministratore' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
