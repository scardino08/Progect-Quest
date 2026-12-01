<x-layouts.admin title="Classi">
    <p class="text-ink/60 dark:text-white/60">
        Ogni classe ha le sue pause, che possono cambiare in base al giorno: chi sceglie la classe sopra il calendario vede e prenota solo quelle.
        Scrivi una pausa per riga, per esempio <span class="font-semibold">10:00-10:15</span>. Lascia vuoto un giorno senza pause.
    </p>

    @php
        $days = collect(config('booking.days'))->mapWithKeys(fn ($day) => [$day => \App\Http\Requests\Admin\SaveSchoolClassRequest::dayName($day)]);
    @endphp

    <div class="mt-6 grid gap-4">
        @foreach ($classes as $class)
            <div class="card p-5">
                <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="grid gap-4">
                    @csrf
                    @method('PUT')
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="text-ink/50 dark:text-white/50">Nome</span>
                            <input name="name" value="{{ $class->name }}" required maxlength="50" class="input font-display font-bold">
                        </label>
                        <span class="text-xs text-ink/50 dark:text-white/50">{{ $class->bookings_count }} pause prenotate in programma</span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach ($days as $day => $dayName)
                            @php($daySlots = $class->slotsOn($day))
                            <label class="flex flex-col gap-1 text-sm">
                                <span class="font-medium">{{ $dayName }}</span>
                                <textarea name="breaks[{{ $day }}]" rows="{{ max(3, $daySlots->count()) }}" class="input font-mono text-xs">{{ $daySlots->map(fn ($times) => $times['start'].'-'.$times['end'])->join("\n") }}</textarea>
                            </label>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <button type="submit" class="btn-secondary">Salva {{ $class->name }}</button>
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
    <form method="POST" action="{{ route('admin.classes.store') }}" class="card mt-4 grid gap-4 p-5">
        @csrf
        <label class="flex flex-col gap-1 text-sm sm:max-w-xs">
            <span class="text-ink/50 dark:text-white/50">Nome</span>
            <input name="name" required maxlength="50" placeholder="3A" class="input" value="{{ old('name') }}">
        </label>
        <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($days as $day => $dayName)
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">{{ $dayName }}</span>
                    <textarea name="breaks[{{ $day }}]" rows="3" class="input font-mono text-xs" placeholder="10:00-10:15">{{ old('breaks.'.$day) }}</textarea>
                </label>
            @endforeach
        </div>
        <button type="submit" class="btn-primary justify-self-start">Aggiungi</button>
    </form>
</x-layouts.admin>
