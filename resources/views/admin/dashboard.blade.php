<x-layouts.admin title="Panoramica">
    @php
        $tiles = [
            ['value' => $stats['today'], 'label' => 'prenotazioni oggi'],
            ['value' => $stats['week'], 'label' => 'prenotazioni questa settimana'],
            ['value' => $stats['upcoming'], 'label' => 'prenotazioni in programma'],
            ['value' => $stats['atHome'], 'label' => 'visori a casa oggi'],
            ['value' => $stats['headsets'].' su '.$stats['headsetsTotal'], 'label' => 'visori prenotabili'],
            ['value' => $stats['users'], 'label' => 'utenti registrati'],
        ];
    @endphp

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($tiles as $tile)
            <div class="card p-5">
                <dt class="text-sm text-ink/60 dark:text-white/60">{{ $tile['label'] }}</dt>
                <dd class="font-display mt-2 text-3xl font-bold tabular-nums">{{ $tile['value'] }}</dd>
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
                <p class="mt-6 text-ink/60 dark:text-white/60">Oggi non ci sono pause. <a href="{{ route('admin.breaks.index') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Aggiungine una</a>.</p>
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
</x-layouts.admin>
