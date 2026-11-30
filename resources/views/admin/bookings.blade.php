<x-layouts.admin title="Prenotazioni">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Giorno</span>
            <input type="date" name="data" value="{{ $date }}" class="input">
        </label>
        <button type="submit" class="btn-secondary">Filtra</button>
        @if ($date)
            <a href="{{ route('admin.bookings') }}" class="btn-secondary">Tutte le prossime</a>
        @endif
    </form>

    <p class="mt-4 text-sm text-zinc-500">
        {{ $date ? 'Prenotazioni del '.\Illuminate\Support\Carbon::parse($date)->translatedFormat('j F Y') : 'Prenotazioni da oggi in avanti' }}
        ({{ $bookings->total() }})
    </p>

    @if ($bookings->isEmpty())
        <div class="card mt-4 p-8 text-center text-zinc-500">Nessuna prenotazione.</div>
    @else
        <div class="card mt-4 overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="border-b border-zinc-200 text-left text-zinc-500 dark:border-zinc-800">
                    <tr>
                        <th class="p-3 font-medium">Giorno</th>
                        <th class="p-3 font-medium">Orario</th>
                        <th class="p-3 font-medium">Visore</th>
                        <th class="p-3 font-medium">Prenotato da</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($bookings as $booking)
                        <tr>
                            <td class="p-3 capitalize">{{ $booking->date->translatedFormat('D j M') }}</td>
                            <td class="p-3">{{ $booking->slotLabel() }}</td>
                            <td class="p-3">{{ $booking->headset->name }}</td>
                            <td class="p-3">
                                {{ $booking->user->name }}
                                <span class="block text-xs text-zinc-500">{{ $booking->user->email }}</span>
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
</x-layouts.admin>
