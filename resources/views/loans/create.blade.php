<x-layouts.app title="Porta a casa un visore">
    <div class="mx-auto max-w-xl px-4 py-12">
        <a href="{{ route('bookings.index') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-ink/60 transition hover:text-iris dark:text-white/60">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            Le mie prenotazioni
        </a>

        <div class="card animate-rise relative mt-6 overflow-hidden">
            <div class="bg-lens px-6 py-6 text-white">
                <p class="text-sm text-white/80">Prestito</p>
                <h1 class="font-display mt-1 text-3xl font-bold">Porta a casa un visore</h1>
                <p class="mt-1 text-white/90">Fino a {{ $maxDays }} giorni, giorno di ritiro e di riconsegna compresi.</p>
            </div>

            <form method="POST" action="{{ route('loans.store') }}" class="grid gap-5 p-6">
                @csrf

                <label class="flex flex-col gap-1.5 text-sm">
                    <span class="font-semibold">La tua classe</span>
                    <select name="classe" class="input">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((int) old('classe', $schoolClass?->id) === $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex flex-col gap-1.5 text-sm">
                        <span class="font-semibold">Lo prendo il</span>
                        <input type="date" name="start_date" required class="input"
                               min="{{ $today->toDateString() }}" max="{{ $lastDate->toDateString() }}"
                               value="{{ old('start_date', $today->toDateString()) }}">
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm">
                        <span class="font-semibold">Lo riporto il</span>
                        <input type="date" name="end_date" required class="input"
                               min="{{ $today->toDateString() }}"
                               value="{{ old('end_date', $today->copy()->addDays(2)->toDateString()) }}">
                    </label>
                </div>

                <p class="text-sm text-ink/60 dark:text-white/60">
                    Il visore ti viene assegnato a caso tra quelli liberi per tutto il periodo. In quei giorni non sarà prenotabile per le pause.
                </p>

                @if ($errors->any())
                    <div class="animate-pop rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-400/10 dark:text-rose-200">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <button type="submit" class="btn-primary w-full py-3 text-base">Prenota il prestito</button>
            </form>
        </div>
    </div>
</x-layouts.app>
