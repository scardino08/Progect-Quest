<x-layouts.admin title="Classi">
    <p class="text-ink/60 dark:text-white/60">Le classi tra cui sceglie chi prenota e i giorni in cui fanno lezione. Le pause di ogni classe si aggiungono nella scheda Pause, solo nei suoi giorni di lezione.</p>

    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
        @foreach ($classes as $class)
            <li class="card p-4">
                <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PUT')
                    <label class="flex grow flex-col gap-1 text-sm">
                        <span class="text-ink/50 dark:text-white/50">Nome</span>
                        <input name="name" value="{{ $class->name }}" required maxlength="50" class="input font-display font-bold">
                    </label>
                    <x-school-days-picker :selected="$class->schoolDays()" />
                    <button type="submit" class="btn-secondary">Salva</button>
                </form>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-ink/50 dark:text-white/50">
                    <span>{{ $class->break_sessions_count }} pause e {{ $class->bookings_count }} prenotazioni in programma</span>
                    @if ($classes->count() > 1)
                        <form method="POST" action="{{ route('admin.classes.destroy', $class) }}"
                              onsubmit="return confirm(@js('Eliminare la classe '.$class->name.'? Verranno eliminate anche le sue pause e le prenotazioni.'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-11 px-1 text-sm font-medium text-rose-600 hover:underline dark:text-rose-300">Elimina</button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    <h2 class="font-display mt-10 text-xl font-bold tracking-tight">Aggiungi una classe</h2>
    <form method="POST" action="{{ route('admin.classes.store') }}" class="card mt-4 flex flex-wrap items-end gap-3 p-4 sm:max-w-md">
        @csrf
        <label class="flex grow flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Nome</span>
            <input name="name" required maxlength="50" placeholder="3A" class="input" value="{{ old('name') }}">
        </label>
        <x-school-days-picker :selected="old('school_days', array_keys(\App\Models\SchoolClass::WEEK_DAYS))" />
        <button type="submit" class="btn-primary">Aggiungi</button>
    </form>
</x-layouts.admin>
