@props(['calendar', 'route', 'anchor' => null])

@php
    $weekUrl = fn ($week) => route($route, $week ? ['settimana' => $week->toDateString()] : []).($anchor ? '#'.$anchor : '');
    $canBook = auth()->check();
@endphp

<div {{ $attributes }}>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <p class="text-sm text-zinc-600 dark:text-zinc-400">
            Settimana dal {{ $calendar->weekStart->translatedFormat('j F') }} al {{ $calendar->days->last()?->translatedFormat('j F Y') }}
        </p>
        <div class="flex gap-2">
            <a href="{{ $weekUrl($calendar->weekStart->subWeek()) }}" class="btn-secondary" aria-label="Settimana precedente">&larr;</a>
            @unless ($calendar->isCurrentWeek)
                <a href="{{ $weekUrl(null) }}" class="btn-secondary">Oggi</a>
            @endunless
            <a href="{{ $weekUrl($calendar->weekStart->addWeek()) }}" class="btn-secondary" aria-label="Settimana successiva">&rarr;</a>
        </div>
    </div>

    <div class="card mt-4 overflow-x-auto">
        <table class="w-full min-w-[720px] table-fixed border-collapse text-sm">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-800">
                    <th class="w-28 p-3 text-left font-medium text-zinc-500">Pausa</th>
                    @foreach ($calendar->days as $day)
                        <th @class([
                            'p-3 text-left font-medium',
                            'text-zinc-900 dark:text-zinc-100' => $day->isToday(),
                            'text-zinc-500' => ! $day->isToday(),
                        ])>
                            <span class="block capitalize">{{ $day->translatedFormat('l') }}</span>
                            <span class="block text-xs font-normal">{{ $day->translatedFormat('j M') }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($calendar->slots as $slot => $times)
                    <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800">
                        <td class="p-3 align-top text-zinc-500">{{ $times['start'] }}–{{ $times['end'] }}</td>
                        @foreach ($calendar->days as $day)
                            @php
                                $cell = $calendar->cells[$day->toDateString()][$slot];
                                $open = $cell['bookable'] && $cell['free'] > 0;
                                $tag = $open && $canBook ? 'a' : 'div';
                            @endphp
                            <td class="p-1.5 align-top">
                                <{{ $tag }}
                                    @if ($tag === 'a') href="{{ route('bookings.create', ['data' => $day->toDateString(), 'fascia' => $slot]) }}" @endif
                                    @class([
                                        'block h-full rounded-md p-2',
                                        'border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800' => $open,
                                        'hover:border-zinc-400 hover:bg-white dark:hover:border-zinc-500' => $tag === 'a',
                                        'text-zinc-400 dark:text-zinc-600' => ! $open,
                                    ])>
                                    <span @class(['block', 'font-medium' => $open])>
                                        @if ($open)
                                            {{ $cell['free'] }} su {{ $calendar->total }} liberi
                                        @elseif ($cell['bookable'])
                                            Al completo
                                        @else
                                            {{ count($cell['booked']) ? count($cell['booked']).' prenotati' : '—' }}
                                        @endif
                                    </span>
                                    @if ($cell['booked'])
                                        <span class="mt-1 block text-xs text-zinc-500" title="Prenotati: {{ implode(', ', $cell['booked']) }}">
                                            {{ implode(', ', $cell['booked']) }}
                                        </span>
                                    @endif
                                    @if ($cell['mine'])
                                        <span class="mt-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Ne hai {{ $cell['mine'] }}</span>
                                    @endif
                                </{{ $tag }}>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
