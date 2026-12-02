<x-layouts.app title="Le mie prenotazioni">
    <div class="mx-auto max-w-3xl px-4 py-12">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display text-3xl font-bold tracking-tight">Le mie prenotazioni</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('breaks.index') }}" class="btn-primary">Prenota un visore</a>
                <a href="{{ route('loans.create') }}" class="btn-secondary">Porta a casa un visore</a>
            </div>
        </div>

        <section class="mt-10" aria-labelledby="in-classe">
            <h2 id="in-classe" class="font-display text-xl font-bold">In classe</h2>

            @if ($bookings->isEmpty())
                <div class="card mt-4 flex flex-col items-center gap-4 p-8 text-center">
                    <x-logo class="h-9 w-auto opacity-60" />
                    <p class="text-ink/60 dark:text-white/60">Non hai visori prenotati. Scegli una pausa libera e prenota un visore.</p>
                </div>
            @else
                <ul class="mt-4 grid gap-3">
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
        </section>

        <section class="mt-10" aria-labelledby="a-casa">
            <h2 id="a-casa" class="font-display text-xl font-bold">A casa</h2>

            @if ($loans->isEmpty())
                <div class="card mt-4 flex flex-col items-center gap-4 p-8 text-center">
                    <p class="text-ink/60 dark:text-white/60">Non hai visori da portare a casa.</p>
                    <a href="{{ route('loans.create') }}" class="btn-secondary">Porta a casa un visore</a>
                </div>
            @else
                <ul class="mt-4 grid gap-3">
                    @foreach ($loans as $loan)
                        <li class="card flex flex-wrap items-center gap-4 p-4">
                            <span class="bg-lens flex size-14 shrink-0 items-center justify-center rounded-2xl text-white" aria-hidden="true">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
                            </span>
                            <div class="grow">
                                <p class="font-semibold">{{ $loan->headset->name }}</p>
                                <p class="text-sm text-ink/60 dark:text-white/60">
                                    {{ ucfirst($loan->periodLabel()) }}@if ($loan->schoolClass), classe {{ $loan->schoolClass->name }}@endif
                                </p>
                                @if ($loan->isOverdue())
                                    <p class="mt-1 text-sm font-semibold text-rose-600 dark:text-rose-300">Da riportare: la riconsegna era il {{ $loan->end_date->translatedFormat('j F') }}</p>
                                @endif
                            </div>
                            @can('delete', $loan)
                                <form method="POST" action="{{ route('loans.destroy', $loan) }}" onsubmit="return confirm('Annullare questo prestito?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger">Annulla</button>
                                </form>
                            @else
                                <span class="text-sm text-ink/40 dark:text-white/40">{{ $loan->isOverdue() ? 'In ritardo' : 'In prestito' }}</span>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
