<x-layouts.app title="Prenota">
    <div class="mx-auto max-w-xl px-4 py-12">
        <a href="{{ route('calendar', ['settimana' => $weekStart->toDateString(), 'classe' => $schoolClass->id]) }}" class="inline-flex items-center gap-1 text-sm font-medium text-ink/60 transition hover:text-iris dark:text-white/60">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            Torna al calendario
        </a>

        <div class="card animate-rise relative mt-6 overflow-hidden">
            <div class="bg-lens px-6 py-6 text-white">
                <p class="text-sm text-white/80">Pausa</p>
                <p class="font-display mt-1 text-3xl font-bold">{{ $slotLabel }}</p>
                <p class="mt-1"><span class="capitalize">{{ $date->translatedFormat('l j F Y') }}</span>, classe {{ $schoolClass->name }}</p>
            </div>

            <form method="POST" action="{{ route('bookings.store') }}" class="p-6">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="slot" value="{{ $slot }}">
                <input type="hidden" name="classe" value="{{ $schoolClass->id }}">

                @if ($free === 0)
                    <p class="text-ink/70 dark:text-white/70">In questa pausa non ci sono più visori liberi. Scegline un'altra dal calendario.</p>
                @else
                    <fieldset>
                        <legend class="font-semibold">Quanti visori ti servono?</legend>
                        <p class="mt-1 text-sm text-ink/60 dark:text-white/60">
                            Liberi: {{ $free }} su {{ $total }}. I visori ti vengono assegnati a caso tra quelli liberi.
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            @for ($quantity = 1; $quantity <= $free; $quantity++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="quantity" value="{{ $quantity }}" class="peer sr-only"
                                           @checked((int) old('quantity', 1) === $quantity)>
                                    <span class="font-display flex size-14 items-center justify-center rounded-2xl border border-ink/10 bg-white/60 text-xl font-bold transition duration-200 peer-checked:border-iris peer-checked:bg-iris peer-checked:text-white peer-checked:shadow-lg peer-checked:shadow-iris/30 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-iris hover:border-iris/50 dark:border-white/10 dark:bg-white/5">
                                        {{ $quantity }}
                                    </span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                @endif

                @if ($errors->any())
                    <div class="animate-pop mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-400/10 dark:text-rose-200">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($free > 0)
                    <button type="submit" class="btn-primary mt-6 w-full py-3 text-base">Prenota</button>
                @endif
            </form>
        </div>
    </div>
</x-layouts.app>
