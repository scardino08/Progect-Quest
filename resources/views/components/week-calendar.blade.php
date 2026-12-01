@props(['calendar', 'route', 'anchor' => null])

@php
    $classParam = $calendar->schoolClass ? ['classe' => $calendar->schoolClass->id] : [];
    $weekUrl = fn ($week) => route($route, [...($week ? ['settimana' => $week->toDateString()] : []), ...$classParam]).($anchor ? '#'.$anchor : '');
    $canBook = auth()->check();
@endphp

<div {{ $attributes }}>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="font-medium text-ink/70 dark:text-white/70">
            Settimana dal {{ $calendar->weekStart->translatedFormat('j F') }} al {{ $calendar->days->last()?->translatedFormat('j F Y') }}
        </p>
        <div class="flex items-center gap-2">
            <a href="{{ $weekUrl($calendar->weekStart->subWeek()) }}" class="btn-secondary size-10 p-0" aria-label="Settimana precedente">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            </a>
            @unless ($calendar->isCurrentWeek)
                <a href="{{ $weekUrl(null) }}" class="btn-secondary h-10">Oggi</a>
            @endunless
            <a href="{{ $weekUrl($calendar->weekStart->addWeek()) }}" class="btn-secondary size-10 p-0" aria-label="Settimana successiva">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 4.8a.75.75 0 0 1 1.06 0l4.67 4.67a.75.75 0 0 1 0 1.06L8.26 15.2a.75.75 0 1 1-1.06-1.06L11.34 10 7.2 5.86a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
            </a>
        </div>
    </div>

    <div class="card mt-4 overflow-x-auto p-2">
        <table class="w-full min-w-[760px] table-fixed border-separate border-spacing-1.5 text-sm">
            <thead>
                <tr>
                    <th class="w-28 px-2 pb-1 text-left text-xs font-medium text-ink/50 dark:text-white/40">Pausa</th>
                    @foreach ($calendar->days as $day)
                        <th class="px-2 pb-1 text-left">
                            <span @class([
                                'inline-flex flex-col rounded-2xl px-3 py-1.5',
                                'bg-lens text-white shadow-md shadow-iris/30' => $day->isToday(),
                                'text-ink/70 dark:text-white/70' => ! $day->isToday(),
                            ])>
                                <span class="font-semibold capitalize">{{ $day->translatedFormat('l') }}</span>
                                <span @class(['text-xs font-normal', 'text-white/80' => $day->isToday(), 'text-ink/50 dark:text-white/40' => ! $day->isToday()])>{{ $day->translatedFormat('j M') }}</span>
                            </span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($calendar->slots as $slot => $times)
                    <tr>
                        <td class="px-2 align-middle font-display text-xs font-medium whitespace-nowrap text-ink/60 dark:text-white/50">{{ $times['start'] }}–{{ $times['end'] }}</td>
                        @foreach ($calendar->days as $day)
                            @php
                                $cell = $calendar->cells[$day->toDateString()][$slot];
                            @endphp
                            @if (! $cell)
                                <td class="align-top"><span class="sr-only">Nessuna pausa</span></td>
                                @continue
                            @endif
                            @php
                                $booked = count($cell['booked']);
                                $open = $cell['bookable'] && $cell['free'] > 0;
                                $tag = $open && $canBook ? 'a' : 'div';
                            @endphp
                            <td class="align-top">
                                <{{ $tag }}
                                    @if ($tag === 'a') href="{{ route('bookings.create', ['data' => $day->toDateString(), 'fascia' => $slot, ...$classParam]) }}" @endif
                                    @class([
                                        'group relative block h-full rounded-2xl border p-2.5 transition duration-200',
                                        'border-lumen/30 bg-gradient-to-br from-lumen/15 to-iris/10 dark:from-lumen/15 dark:to-iris/15' => $open && $booked === 0,
                                        'border-iris/30 bg-gradient-to-br from-iris/15 to-flare/10 dark:from-iris/20 dark:to-flare/10' => $open && $booked > 0,
                                        'hover:-translate-y-0.5 hover:border-iris hover:shadow-lg hover:shadow-iris/20' => $tag === 'a',
                                        'border-transparent bg-ink/[0.03] text-ink/40 dark:bg-white/[0.03] dark:text-white/30' => ! $open,
                                        'ring-2 ring-flare/70 ring-offset-2 ring-offset-white dark:ring-offset-night' => $cell['mine'],
                                    ])>
                                    @if ($cell['label'] !== $times['start'].'–'.$times['end'])
                                        <span class="mb-1 block text-xs text-ink/60 dark:text-white/60">{{ $cell['label'] }}</span>
                                    @endif
                                    <span @class(['block text-[13px]', 'font-semibold' => $open])>
                                        @if ($open)
                                            {{ $cell['free'] }} su {{ $calendar->total }} liberi
                                        @elseif ($cell['bookable'])
                                            Al completo
                                        @else
                                            {{ $booked ? $booked.' prenotati' : '—' }}
                                        @endif
                                    </span>
                                    @if ($calendar->total > 0 && ($open || $booked))
                                        <span class="mt-2 flex gap-1" @if ($booked) title="Prenotati: {{ implode(', ', $cell['booked']) }}" @endif>
                                            @for ($i = 0; $i < $calendar->total; $i++)
                                                <span @class([
                                                    'size-2 rounded-full',
                                                    'bg-lens' => $i < $booked,
                                                    'border border-ink/20 dark:border-white/25' => $i >= $booked,
                                                ])></span>
                                            @endfor
                                        </span>
                                        @if ($booked)
                                            <span class="sr-only">Prenotati: {{ implode(', ', $cell['booked']) }}</span>
                                        @endif
                                    @endif
                                    @if ($cell['bookers'])
                                        <ul class="mt-2 grid gap-1 border-t border-ink/10 pt-2 text-xs dark:border-white/10">
                                            @foreach ($cell['bookers'] as $booker)
                                                <li class="leading-tight" title="{{ $booker['name'] }}: {{ implode(', ', $booker['headsets']) }}">
                                                    <span class="block truncate font-semibold text-ink dark:text-white">{{ $booker['name'] }}</span>
                                                    <span class="block truncate text-ink/60 dark:text-white/60">{{ implode(', ', $booker['headsets']) }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @elseif ($cell['mine'])
                                        <span class="mt-1.5 block text-xs font-semibold text-flare">Ne hai {{ $cell['mine'] }}</span>
                                    @endif
                                </{{ $tag }}>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink/50 dark:text-white/40">
        <span class="flex items-center gap-1.5"><span class="bg-lens size-2 rounded-full"></span> visore prenotato</span>
        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full border border-ink/20 dark:border-white/25"></span> visore libero</span>
        @auth
            <span class="flex items-center gap-1.5"><span class="size-3 rounded ring-2 ring-flare/70"></span> hai una prenotazione</span>
        @endauth
    </div>
</div>
