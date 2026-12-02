<x-layouts.admin title="Panoramica">
    @php
        $tiles = [
            ['value' => $stats['today'], 'label' => 'prenotazioni oggi'],
            ['value' => $stats['week'], 'label' => 'prenotazioni questa settimana'],
            ['value' => $stats['upcoming'], 'label' => 'prenotazioni in programma'],
            ['value' => $stats['atHome'], 'label' => 'visori a casa oggi'],
            $nextBreak
                ? ['value' => $nextBreakFree.' su '.$stats['headsets'], 'label' => 'visori liberi nella prossima pausa', 'note' => ($nextBreak->date->isToday() ? 'oggi' : $nextBreak->date->translatedFormat('D j M')).' '.$nextBreak->label().', '.$nextBreak->schoolClass->name.($nextBreak->hasStarted() ? ' (in corso)' : '')]
                : ['value' => $stats['headsets'].' su '.$stats['headsets'], 'label' => 'visori liberi', 'note' => 'nessuna pausa in programma'],
            ['value' => $stats['students'], 'label' => 'studenti registrati'],
        ];
    @endphp

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($tiles as $tile)
            <div class="card p-5">
                <dt class="text-sm text-ink/60 dark:text-white/60">{{ $tile['label'] }}</dt>
                <dd class="font-display mt-2 text-3xl font-bold tabular-nums">{{ $tile['value'] }}</dd>
                @isset($tile['note'])
                    <dd class="mt-1 text-xs text-ink/55 dark:text-white/55">{{ $tile['note'] }}</dd>
                @endisset
            </div>
        @endforeach
    </dl>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <section class="card p-6" aria-labelledby="oggi">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="oggi" class="font-display text-lg font-bold">Oggi</h2>
                <p class="text-sm text-ink/60 capitalize dark:text-white/60">{{ today()->translatedFormat('l j F') }}</p>
            </div>

            @if ($breaksToday === 0)
                <p class="mt-6 text-ink/60 dark:text-white/60">Oggi non ci sono pause. <a href="{{ route('admin.breaks.index') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Prenotane una</a>.</p>
            @else
                @if ($todayBookings->isEmpty())
                    <p class="mt-6 text-ink/60 dark:text-white/60">Nessuna prenotazione per oggi.</p>
                @else
                    <ol class="mt-4 grid gap-2">
                        @foreach ($todayBookings as $label => $bookings)
                            <li class="grid grid-cols-[6.5rem_1fr] items-start gap-3 rounded-2xl bg-iris/[0.06] px-3 py-2.5 dark:bg-iris/10">
                                <span class="font-display pt-0.5 text-xs font-medium text-ink/60 dark:text-white/50">{{ $label }}</span>
                                <ul class="grid gap-1 text-sm">
                                    @foreach ($bookings as $booking)
                                        <li class="flex flex-wrap justify-between gap-x-3">
                                            <span>
                                                <span class="font-medium">{{ $booking->user->name }}</span>
                                                @if ($booking->schoolClass)
                                                    <span class="text-ink/50 dark:text-white/40">({{ $booking->schoolClass->name }})</span>
                                                @endif
                                            </span>
                                            <span class="text-ink/60 dark:text-white/60">{{ $booking->headset->name }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ol>
                @endif
            @endif

            <a href="{{ route('admin.bookings') }}" class="btn-secondary mt-5">Tutte le prenotazioni</a>
        </section>

        <section class="card p-6" aria-labelledby="utilizzo">
            <h2 id="utilizzo" class="font-display text-lg font-bold">Utilizzo dei visori</h2>
            <p class="mt-1 text-sm text-ink/60 dark:text-white/60">Pause prenotate negli ultimi {{ \App\Http\Controllers\Admin\DashboardController::USAGE_DAYS }} giorni, oggi compreso.</p>

            <ul class="mt-5 grid gap-4">
                @foreach ($usage as $headset)
                    @php($count = $headset->recent_bookings_count)
                    <li title="{{ $headset->name }}: {{ $count }} {{ $count === 1 ? 'pausa prenotata' : 'pause prenotate' }}">
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="font-medium">
                                {{ $headset->name }}
                                @unless ($headset->is_active)
                                    <span class="font-normal text-ink/50 dark:text-white/40">(non prenotabile)</span>
                                @endunless
                            </span>
                            <span class="tabular-nums text-ink/70 dark:text-white/70">{{ $count }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-ink/[0.06] dark:bg-white/[0.08]" aria-hidden="true">
                            @if ($count > 0)
                                <div class="h-2 rounded-full bg-iris" style="width: {{ max(2, round($count / $usageMax * 100)) }}%"></div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1.3fr]">
        <section class="card p-6" aria-labelledby="iscritti">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="iscritti" class="font-display text-lg font-bold">Ultimi iscritti</h2>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-iris underline-offset-4 hover:underline">Tutti gli utenti</a>
            </div>

            @if ($newUsers->isEmpty())
                <p class="mt-6 text-ink/60 dark:text-white/60">Nessuno si è ancora registrato.</p>
            @else
                <ul class="mt-4 divide-y divide-ink/10 dark:divide-white/10">
                    @foreach ($newUsers as $newUser)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2.5 text-sm">
                            <span>
                                <span class="font-bold">{{ $newUser->name }}</span>
                                <span class="block text-xs text-ink/50 dark:text-white/50">{{ $newUser->email }}</span>
                            </span>
                            <span class="text-right text-ink/60 dark:text-white/60">
                                @if ($newUser->created_at)
                                    {{ $newUser->created_at->isToday() ? 'oggi alle '.$newUser->created_at->format('H:i') : $newUser->created_at->translatedFormat('j M') }}
                                @endif
                                <span class="block text-xs">{{ $newUser->bookings_count === 0 ? 'nessuna prenotazione' : ($newUser->bookings_count === 1 ? '1 visore prenotato' : $newUser->bookings_count.' visori prenotati') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-6" aria-labelledby="ultime-prenotazioni">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="ultime-prenotazioni" class="font-display text-lg font-bold">Ultime prenotazioni</h2>
                <a href="{{ route('admin.bookings') }}" class="text-sm font-bold text-iris underline-offset-4 hover:underline">Tutte le prenotazioni</a>
            </div>

            @if ($recentBookings->isEmpty())
                <p class="mt-6 text-ink/60 dark:text-white/60">Nessuno ha ancora prenotato.</p>
            @else
                <ul class="mt-4 divide-y divide-ink/10 dark:divide-white/10">
                    @foreach ($recentBookings as $group)
                        @php($first = $group->first())
                        <li class="grid gap-1 py-2.5 text-sm sm:grid-cols-[1fr_auto] sm:gap-4">
                            <span>
                                <span class="font-bold">{{ $first->user->name }}</span>
                                <span class="text-ink/60 dark:text-white/60">
                                    {{ $group->count() === 1 ? 'ha prenotato 1 visore' : 'ha prenotato '.$group->count().' visori' }}
                                    per {{ $first->date->isToday() ? 'oggi' : $first->date->translatedFormat('l j M') }}, {{ $first->slotLabel() }}{{ $first->schoolClass ? ', '.$first->schoolClass->name : '' }}
                                </span>
                                <span class="mt-1 flex flex-wrap gap-1.5">
                                    @foreach ($group as $booking)
                                        <span class="rounded-sm border border-ink/15 px-2 py-0.5 text-xs font-bold dark:border-white/15">{{ $booking->headset->name }}</span>
                                    @endforeach
                                </span>
                            </span>
                            <span class="text-xs text-ink/50 sm:text-right dark:text-white/50">
                                {{ $first->created_at?->diffForHumans() }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
