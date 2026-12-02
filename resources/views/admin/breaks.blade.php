<x-layouts.admin title="Pause">
    <p class="text-ink/60 dark:text-white/60">
        Qui prenoti le pause di ogni classe. Gli studenti vedono solo queste e ci prenotano i visori.
    </p>

    <form method="POST" action="{{ route('admin.breaks.store') }}" class="card mt-6 grid gap-5 p-5 md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] md:items-start">
        @csrf
        <div class="flex flex-col gap-4">
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Classe</span>
                <select name="school_class_id" id="classe-pausa" class="input" required>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((int) old('school_class_id', $selectedClass?->id) === $class->id)>{{ $class->name }} ({{ $class->schoolDaysLabel() }})</option>
                    @endforeach
                </select>
            </label>
            <x-date-calendar name="date" :value="old('date', today()->toDateString())" :min="$calendar['min']" :max="$calendar['max']"
                             :school-days="$calendar['schoolDays']" :break-days="$calendar['breakDays']" class-select="#classe-pausa" />
        </div>
        <div class="flex flex-col gap-4">
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Orari, uno per riga</span>
                <textarea name="times" rows="5" required class="input font-mono" placeholder="10:00-10:15&#10;11:00-11:15&#10;12:00-12:15">{{ old('times') }}</textarea>
            </label>
            <button type="submit" class="btn-primary py-3">Prenota la pausa</button>
        </div>
    </form>

    <h2 class="font-display mt-10 text-xl font-bold tracking-tight">In programma</h2>
    <x-break-list :board="$board" :show-class="true" :admin="true" class="mt-4" />
</x-layouts.admin>
