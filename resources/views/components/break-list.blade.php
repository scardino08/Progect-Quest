@props(['board', 'showClass' => false, 'admin' => false])

{{-- Upcoming breaks grouped by day, with the free headsets of each. --}}
<div {{ $attributes->class('grid gap-6') }}>
    @forelse ($board->items->groupBy(fn ($item) => $item['session']->date->toDateString()) as $date => $items)
        @php
            $day = $items->first()['session']->date;
        @endphp
        <section aria-label="{{ $day->translatedFormat('l j F') }}">
            <h3 class="flex items-baseline gap-3">
                <span class="font-display text-lg font-bold capitalize">{{ $day->isToday() ? 'Oggi' : ($day->isTomorrow() ? 'Domani' : $day->translatedFormat('l')) }}</span>
                <span class="text-sm text-ink/60 dark:text-white/60">{{ $day->translatedFormat('j F') }}</span>
            </h3>

            <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    @php
                        $session = $item['session'];
                        $open = $item['free'] > 0 && ! $session->hasStarted();
                    @endphp
                    <li @class([
                        'card flex flex-col gap-3 p-4',
                        'border-l-4 border-l-flare' => $item['mine'] && ! $admin,
                    ])>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-display text-xl font-bold">{{ $session->label() }}</p>
                                @if ($showClass)
                                    <p class="text-sm text-ink/60 dark:text-white/60">Classe {{ $session->schoolClass->name }}</p>
                                @endif
                            </div>
                            <span @class([
                                'rounded-sm px-2 py-0.5 text-xs font-bold whitespace-nowrap',
                                'bg-lumen/12 text-lumen' => $open,
                                'bg-ink/5 text-ink/50 dark:bg-white/5 dark:text-white/40' => ! $open,
                            ])>
                                {{ $item['free'] > 0 ? $item['free'].' su '.$board->total.' liberi' : 'Al completo' }}
                            </span>
                        </div>

                        @if ($board->total > 0)
                            <span class="flex gap-1" @if ($item['booked']) title="Prenotati: {{ implode(', ', $item['booked']) }}" @endif>
                                @for ($i = 0; $i < $board->total; $i++)
                                    <span @class([
                                        'size-3 rounded-[2px]',
                                        'bg-iris' => $i < count($item['booked']),
                                        'border border-ink/20 dark:border-white/25' => $i >= count($item['booked']),
                                    ])></span>
                                @endfor
                            </span>
                            @if ($item['booked'])
                                <span class="sr-only">Prenotati: {{ implode(', ', $item['booked']) }}</span>
                            @endif
                        @endif

                        @if ($item['bookers'])
                            <ul class="grid gap-1 border-t border-ink/10 pt-2 text-xs dark:border-white/10">
                                @foreach ($item['bookers'] as $booker)
                                    <li title="{{ $booker['name'] }}: {{ implode(', ', $booker['headsets']) }}">
                                        <span class="font-semibold">{{ $booker['name'] }}</span>
                                        <span class="text-ink/60 dark:text-white/60">– {{ implode(', ', $booker['headsets']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2">
                            @if ($item['mine'] && ! $admin)
                                <span class="text-sm font-semibold text-flare">{{ $item['mine'] === 1 ? 'Hai il tuo visore' : 'Hai '.$item['mine'].' visori' }}</span>
                            @else
                                <span></span>
                            @endif

                            @if ($admin)
                                <form method="POST" action="{{ route('admin.breaks.destroy', $session) }}"
                                      onsubmit="return confirm(@js('Eliminare la pausa '.$session->label().' della '.$session->schoolClass->name.($session->bookings_count ? '? Verranno annullate anche '.$session->bookings_count.' prenotazioni.' : '?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger py-1.5">Elimina</button>
                                </form>
                            @elseif ($open)
                                @auth
                                    @can('book-headsets')
                                        @if ($item['dayBooked'] && ! $item['mine'])
                                            <span class="text-xs text-ink/55 dark:text-white/55">Hai già una pausa questo giorno</span>
                                        @elseif (! $item['mine'])
                                            <a href="{{ route('bookings.create', $session) }}" class="btn-primary py-2">Prenota un visore</a>
                                        @endif
                                    @endcan
                                @else
                                    <a href="{{ route('login') }}" class="btn-secondary py-2">Accedi per prenotare</a>
                                @endauth
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="card flex flex-col items-center gap-3 p-10 text-center">
            <x-logo class="h-9 w-auto opacity-60" />
            <p class="text-ink/60 dark:text-white/60">{{ $admin ? 'Nessuna pausa in programma. Prenotane una con il modulo qui sopra.' : 'Non ci sono pause in programma per questa classe. Le pause le prenota l\'amministratore.' }}</p>
        </div>
    @endforelse
</div>
