<x-layouts.app title="Le mie prenotazioni">
    <div class="mx-auto max-w-3xl px-4 py-12">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display text-3xl font-bold tracking-tight">Le mie prenotazioni</h1>
            <a href="{{ route('calendar') }}" class="btn-primary">Prenota una pausa</a>
        </div>

        @if ($bookings->isEmpty())
            <div class="card mt-8 flex flex-col items-center gap-4 p-10 text-center">
                <x-logo class="h-10 w-auto opacity-60" />
                <p class="text-ink/60 dark:text-white/60">Non hai prenotazioni in programma. Scegli una pausa libera dal calendario.</p>
                <a href="{{ route('calendar') }}" class="btn-secondary">Apri il calendario</a>
            </div>
        @else
            <ul class="mt-8 grid gap-3">
                @foreach ($bookings as $booking)
                    <li class="card flex flex-wrap items-center gap-4 p-4">
                        <time datetime="{{ $booking->date->toDateString() }}" title="{{ $booking->date->translatedFormat('j F Y') }}" class="bg-lens flex size-14 shrink-0 flex-col items-center justify-center rounded-2xl text-white">
                            <span class="font-display text-lg leading-none font-bold">{{ $booking->date->format('j') }}</span>
                            <span class="text-[11px]">{{ $booking->date->translatedFormat('M') }}</span>
                        </time>
                        <div class="grow">
                            <p class="font-semibold">{{ $booking->headset->name }}</p>
                            <p class="text-sm text-ink/60 dark:text-white/60">
                                <span class="capitalize">{{ $booking->date->translatedFormat('l') }}</span>, pausa {{ $booking->slotLabel() }}@if ($booking->schoolClass), classe {{ $booking->schoolClass->name }}@endif
                            </p>
                        </div>
                        @can('delete', $booking)
                            <form method="POST" action="{{ route('bookings.destroy', $booking) }}" onsubmit="return confirm('Annullare questa prenotazione?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Annulla</button>
                            </form>
                        @else
                            <span class="text-sm text-ink/40 dark:text-white/40">Già iniziata</span>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
