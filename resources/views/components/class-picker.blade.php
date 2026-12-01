@props(['classes', 'selected', 'route', 'anchor' => null])

{{-- Choose the class: the breaks below are the ones of that class. --}}
<form method="GET" action="{{ route($route).($anchor ? '#'.$anchor : '') }}" {{ $attributes->class('card flex flex-wrap items-center gap-x-4 gap-y-3 p-4') }}>
    <label for="classe-{{ $route }}" class="font-semibold">La tua classe</label>
    <select id="classe-{{ $route }}" name="classe" class="input min-w-48 grow sm:grow-0" onchange="this.form.requestSubmit()">
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected($selected?->is($class))>{{ $class->name }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn-secondary">Mostra</button></noscript>
</form>
