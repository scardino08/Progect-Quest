<x-layouts.app title="Le mie prenotazioni">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold">Le mie prenotazioni</h1>
            <a href="{{ route('calendar') }}" class="btn-primary">Nuova prenotazione</a>
        </div>

        @if ($bookings->isEmpty())
            <div class="card mt-6 p-8 text-center text-zinc-500">
                Non hai prenotazioni in programma.
            </div>
        @else
            <ul class="card mt-6 divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($bookings as $booking)
                    <li class="flex flex-wrap items-center justify-between gap-4 p-4">
                        <div>
                            <p class="font-medium">{{ $booking->headset->name }}</p>
                            <p class="text-sm text-zinc-500">
                                <span class="capitalize">{{ $booking->date->translatedFormat('l j F') }}</span>, {{ $booking->slotLabel() }}
                            </p>
                        </div>
                        @can('delete', $booking)
                            <form method="POST" action="{{ route('bookings.destroy', $booking) }}" onsubmit="return confirm('Annullare questa prenotazione?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Annulla</button>
                            </form>
                        @else
                            <span class="text-sm text-zinc-400">Già iniziata</span>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
