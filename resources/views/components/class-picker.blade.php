@props(['classes', 'selected', 'route', 'anchor' => null])

{{-- Choose the class: the calendar below then shows that class's breaks. --}}
<form method="GET" action="{{ route($route).($anchor ? '#'.$anchor : '') }}" {{ $attributes->class('card flex flex-wrap items-center gap-x-4 gap-y-3 p-4') }}>
    @if (request()->filled('settimana'))
        <input type="hidden" name="settimana" value="{{ request('settimana') }}">
    @endif

    <label for="classe-{{ $route }}" class="font-semibold">La tua classe</label>
    <select id="classe-{{ $route }}" name="classe" class="input min-w-48 grow sm:grow-0" onchange="this.form.requestSubmit()">
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected($selected?->is($class))>{{ $class->name }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn-secondary">Mostra</button></noscript>

    @if ($selected)
        <p class="text-sm text-ink/60 dark:text-white/60">
            @if ($selected->hasSameBreaksEveryDay())
                Pause: {{ $selected->slotsOn(config('booking.days')[0])->map(fn ($times) => $times['start'].'–'.$times['end'])->join(', ') }}
            @else
                Le pause cambiano in base al giorno.
            @endif
        </p>
    @endif
</form>
