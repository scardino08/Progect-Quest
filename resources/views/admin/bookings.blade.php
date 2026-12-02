<x-layouts.admin title="Prenotazioni">
    {{-- One part per class. --}}
    <nav class="flex flex-wrap gap-2" aria-label="Classi">
        @foreach ($classes as $class)
            @php($isCurrent = $class->is($schoolClass))
            <a href="{{ route('admin.bookings', ['classe' => $class->id, 'data' => $date ?: null]) }}" @if ($isCurrent) aria-current="page" @endif @class([
                'flex items-center gap-3 rounded-2xl border px-4 py-2.5 transition',
                'border-ink bg-marker text-[#000] dark:border-marker' => $isCurrent,
                'border-ink/10 bg-white/60 hover:border-iris/50 dark:border-white/10 dark:bg-white/5' => ! $isCurrent,
            ])>
                <span class="font-display text-lg font-bold">{{ $class->name }}</span>
                <span @class(['text-xs', 'text-[#000]/70' => $isCurrent, 'text-ink/50 dark:text-white/50' => ! $isCurrent])>
                    {{ $class->bookings_count }} in classe, {{ $class->home_loans_count }} a casa
                </span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-3">
        <input type="hidden" name="classe" value="{{ $schoolClass?->id }}">
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Giorno</span>
            <input type="date" name="data" value="{{ $date }}" class="input">
        </label>
        <button type="submit" class="btn-secondary">Filtra</button>
        @if ($date)
            <a href="{{ route('admin.bookings', ['classe' => $schoolClass?->id]) }}" class="btn-secondary">Tutte le prossime</a>
        @endif
    </form>

    <section class="mt-8" aria-labelledby="in-classe">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="in-classe" class="font-display text-xl font-bold">In classe</h2>
            <p class="text-sm text-ink/50 dark:text-white/50">
                {{ $date ? 'Pause del '.\Illuminate\Support\Carbon::parse($date)->translatedFormat('j F Y') : 'Pause da oggi in avanti' }}
                ({{ $bookings->total() }})
            </p>
        </div>

        @if ($bookings->isEmpty())
            <div class="card mt-4 p-8 text-center text-ink/50 dark:text-white/50">Nessuna pausa prenotata dalla {{ $schoolClass?->name }}.</div>
        @else
            <div class="card mt-4 overflow-x-auto">
                <table class="table-stack w-full min-w-[640px] text-sm">
                    <thead class="border-b border-ink/10 text-left text-ink/50 dark:border-white/10 dark:text-white/50">
                        <tr>
                            <th class="p-3 font-medium">Giorno</th>
                            <th class="p-3 font-medium">Pausa</th>
                            <th class="p-3 font-medium">Visore</th>
                            <th class="p-3 font-medium">Prenotato da</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5 dark:divide-white/5">
                        @foreach ($bookings as $booking)
                            <tr>
                                <td data-label="Giorno" class="p-3 capitalize">{{ $booking->date->translatedFormat('D j M') }}</td>
                                <td data-label="Pausa" class="p-3">{{ $booking->slotLabel() }}</td>
                                <td data-label="Visore" class="p-3">{{ $booking->headset->name }}</td>
                                <td data-label="Prenotato da" class="p-3">
                                    {{ $booking->user->name }}
                                    <span class="block text-xs text-ink/50 dark:text-white/50">{{ $booking->user->email }}</span>
                                </td>
                                <td class="p-3 text-right">
                                    <form method="POST" action="{{ route('bookings.destroy', $booking) }}" onsubmit="return confirm(@js('Annullare la prenotazione di '.$booking->user->name.'?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger py-1">Annulla</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $bookings->links() }}</div>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="a-casa">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="a-casa" class="font-display text-xl font-bold">A casa</h2>
            <p class="text-sm text-ink/50 dark:text-white/50">
                {{ $date ? 'Visori fuori il '.\Illuminate\Support\Carbon::parse($date)->translatedFormat('j F Y') : 'Visori da ritirare o non ancora restituiti' }}
                ({{ $loans->count() }})
            </p>
        </div>

        @if ($loans->isEmpty())
            <div class="card mt-4 p-8 text-center text-ink/50 dark:text-white/50">Nessun visore a casa per la {{ $schoolClass?->name }}.</div>
        @else
            <div class="card mt-4 overflow-x-auto">
                <table class="table-stack w-full min-w-[640px] text-sm">
                    <thead class="border-b border-ink/10 text-left text-ink/50 dark:border-white/10 dark:text-white/50">
                        <tr>
                            <th class="p-3 font-medium">Periodo</th>
                            <th class="p-3 font-medium">Visore</th>
                            <th class="p-3 font-medium">Preso da</th>
                            <th class="p-3 font-medium">Stato</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5 dark:divide-white/5">
                        @foreach ($loans as $loan)
                            <tr>
                                <td data-label="Periodo" class="p-3">{{ ucfirst($loan->periodLabel()) }}</td>
                                <td data-label="Visore" class="p-3">{{ $loan->headset->name }}</td>
                                <td data-label="Preso da" class="p-3">
                                    {{ $loan->user->name }}
                                    <span class="block text-xs text-ink/50 dark:text-white/50">{{ $loan->user->email }}</span>
                                </td>
                                <td data-label="Stato" class="p-3">
                                    @if ($loan->isOverdue())
                                        <span class="font-semibold text-rose-600 dark:text-rose-300">In ritardo</span>
                                    @elseif ($loan->hasStarted())
                                        A casa
                                    @else
                                        Da ritirare
                                    @endif
                                </td>
                                <td class="p-3">
                                    <div class="flex justify-end gap-2">
                                        @if ($loan->hasStarted())
                                            <form method="POST" action="{{ route('admin.loans.returned', $loan) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn-secondary py-1">Restituito</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('loans.destroy', $loan) }}" onsubmit="return confirm(@js('Annullare il prestito di '.$loan->user->name.'?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger py-1">Annulla</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
