<x-layouts.admin title="Utenti">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-ink/60 dark:text-white/60">
                Ci sono due tipi di utenti: l'<strong class="text-ink dark:text-white">amministratore</strong>, che prenota le pause, e lo <strong class="text-ink dark:text-white">studente</strong>, che prenota i visori.
            </p>
            <p class="mt-1 text-sm text-ink/60 dark:text-white/60">
                {{ $studentsCount === 1 ? '1 studente' : $studentsCount.' studenti' }} e {{ $adminsCount === 1 ? '1 amministratore' : $adminsCount.' amministratori' }},
                {{ $registeredThisWeek === 1 ? '1 nuovo iscritto' : $registeredThisWeek.' nuovi iscritti' }} questa settimana.
            </p>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-2 text-sm" aria-label="Mostra per ruolo">
            @foreach (\App\Http\Controllers\Admin\UserController::ROLES as $key => $label)
                <a href="{{ route('admin.users.index', ['ruolo' => $key, 'ordine' => $order]) }}" @if ($role === $key) aria-current="true" @endif @class([
                    'inline-flex min-h-11 items-center rounded-md border px-3 font-bold transition',
                    'border-black bg-marker text-black dark:border-marker' => $role === $key,
                    'border-ink/20 hover:border-iris dark:border-white/20' => $role !== $key,
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        <nav class="flex flex-wrap items-center gap-2 text-sm" aria-label="Ordina gli utenti">
            <span class="text-ink/60 dark:text-white/60">Ordina per</span>
            @foreach (\App\Http\Controllers\Admin\UserController::ORDERS as $key => $label)
                <a href="{{ route('admin.users.index', ['ordine' => $key, 'ruolo' => $role]) }}" @if ($order === $key) aria-current="true" @endif @class([
                    'inline-flex min-h-11 items-center rounded-md border px-3 font-bold transition',
                    'border-black bg-marker text-black dark:border-marker' => $order === $key,
                    'border-ink/20 hover:border-iris dark:border-white/20' => $order !== $key,
                ])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="card mt-4 overflow-x-auto">
        <table class="table-stack w-full min-w-[860px] text-sm">
            <thead class="border-b border-ink/10 text-left text-ink/50 dark:border-white/10 dark:text-white/50">
                <tr>
                    <th class="p-3 font-medium">Nome</th>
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
                        <td data-label="Nome" class="p-3">
                            <span class="font-bold">{{ $user->name }}</span>
                            <span class="block text-xs text-ink/50 dark:text-white/50">{{ $user->email }}</span>
                        </td>
                        <td data-label="Registrato" class="p-3 whitespace-nowrap">
                            @if ($user->created_at)
                                <time datetime="{{ $user->created_at->toIso8601String() }}" title="{{ $user->created_at->translatedFormat('j F Y, H:i') }}">
                                    {{ $user->created_at->isToday() ? 'Oggi, '.$user->created_at->format('H:i') : $user->created_at->translatedFormat('j M Y') }}
                                </time>
                            @else
                                <span class="text-ink/50 dark:text-white/50">Non indicato</span>
                            @endif
                            <span class="block text-xs text-ink/50 dark:text-white/50">{{ $user->google_id ? 'Con Google' : 'Con email e password' }}</span>
                        </td>
                        <td data-label="Prenotazioni" class="p-3">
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
                        <td data-label="Quest usati" class="p-3">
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
                        <td data-label="Ruolo" class="p-3">
                            @if ($user->is(auth()->user()))
                                <span class="font-bold">Amministratore</span> <span class="text-ink/50 dark:text-white/50">(tu)</span>
                            @elseif ($user->isConfiguredAdmin())
                                <span class="font-bold">Amministratore</span> <span class="text-ink/50 dark:text-white/50">(indicato nel file .env)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="is_admin" value="{{ $user->is_admin ? 0 : 1 }}">
                                    <span class="font-bold">{{ $user->roleLabel() }}</span>
                                    <button type="submit" class="btn-secondary py-1">
                                        {{ $user->is_admin ? 'Rendi studente' : 'Rendi amministratore' }}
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
