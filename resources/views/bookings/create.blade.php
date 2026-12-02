<x-layouts.app title="Prenota">
    <div class="mx-auto max-w-xl px-4 py-12">
        <a href="{{ route('breaks.index', ['classe' => $session->school_class_id]) }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-ink/60 transition hover:text-iris dark:text-white/60">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            Torna alle pause
        </a>

        <div class="card animate-rise relative mt-6 overflow-hidden">
            <div class="bg-lens px-6 py-6 text-white">
                <p class="text-sm text-white/80">Pausa</p>
                <p class="font-display mt-1 text-3xl font-bold">{{ $session->label() }}</p>
                <p class="mt-1"><span class="capitalize">{{ $session->date->translatedFormat('l j F Y') }}</span>, classe {{ $session->schoolClass->name }}</p>
            </div>

            <form method="POST" action="{{ route('bookings.store', $session) }}" class="p-6">
                @csrf

                @if ($dayLimit)
                    <p class="text-ink/70 dark:text-white/70">{{ $dayLimit }}</p>
                @elseif ($free === 0)
                    <p class="text-ink/70 dark:text-white/70">In questa pausa non ci sono più visori liberi. Scegline un'altra.</p>
                @else
                    <p class="font-semibold">Ti viene assegnato 1 visore a caso tra i {{ $free }} liberi (su {{ $total }}).</p>
                    <p class="mt-1 text-sm text-ink/60 dark:text-white/60">
                        Per dividere i visori in modo giusto, ogni studente ne prenota uno per sé, in una sola pausa al giorno.
                    </p>
                @endif

                @if ($errors->any())
                    <div class="animate-pop mt-4 rounded-md border-l-4 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-400/10 dark:text-rose-200">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($free > 0 && ! $dayLimit)
                    <button type="submit" class="btn-primary mt-6 w-full py-3 text-base">Prenota il visore</button>
                @endif
            </form>
        </div>
    </div>
</x-layouts.app>
