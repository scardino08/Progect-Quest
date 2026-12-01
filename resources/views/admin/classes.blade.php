<x-layouts.admin title="Classi">
    <p class="text-ink/60 dark:text-white/60">
        Ogni classe ha le sue pause: chi la sceglie sopra il calendario vede e prenota solo quelle.
        Scrivi una pausa per riga, per esempio <span class="font-semibold">08:45-09:00</span>.
    </p>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($classes as $class)
            <div class="card p-5">
                <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="grid gap-3">
                    @csrf
                    @method('PUT')
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-ink/50 dark:text-white/50">Nome</span>
                        <input name="name" value="{{ $class->name }}" required maxlength="50" class="input">
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-ink/50 dark:text-white/50">Pause</span>
                        <textarea name="breaks" rows="{{ max(3, $class->slots()->count()) }}" required class="input font-mono">{{ $class->slots()->map(fn ($times) => $times['start'].'-'.$times['end'])->join("\n") }}</textarea>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs text-ink/50 dark:text-white/50">{{ $class->bookings_count }} prenotazioni in programma</span>
                        <button type="submit" class="btn-secondary">Salva</button>
                    </div>
                </form>
                @if ($classes->count() > 1)
                    <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" class="mt-3 border-t border-ink/10 pt-3 dark:border-white/10"
                          onsubmit="return confirm(@js('Eliminare la classe '.$class->name.'? Le sue prenotazioni restano valide.'))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-medium text-rose-600 hover:underline dark:text-rose-300">Elimina classe</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    <h2 class="font-display mt-10 text-xl font-bold tracking-tight">Aggiungi una classe</h2>
    <form method="POST" action="{{ route('admin.classes.store') }}" class="card mt-4 grid gap-3 p-5 md:max-w-md">
        @csrf
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Nome</span>
            <input name="name" required maxlength="50" placeholder="3A" class="input" value="{{ old('name') }}">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Pause</span>
            <textarea name="breaks" rows="4" required class="input font-mono" placeholder="09:00-09:15&#10;10:00-10:15">{{ old('breaks') }}</textarea>
        </label>
        <button type="submit" class="btn-primary justify-self-start">Aggiungi</button>
    </form>
</x-layouts.admin>
