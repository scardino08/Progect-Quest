<x-layouts.app>
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-14 pb-16 lg:grid-cols-[1.1fr_1fr] lg:pt-20">
        <div class="animate-rise">
            <h1 class="font-display text-4xl leading-[1.1] font-bold tracking-tight text-balance sm:text-5xl">
                Visori VR per le pause di laboratorio
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink/70 dark:text-white/70">
                Ogni ora di laboratorio finisce con una pausa di 15 minuti. Prenota uno o più dei
                {{ $headsets->count() }} Meta Quest per quella pausa: il calendario qui sotto mostra quali sono ancora liberi.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('calendar') }}" class="btn-primary px-6 py-3 text-base">Prenota una pausa</a>
                    <a href="{{ route('bookings.index') }}" class="btn-secondary px-6 py-3 text-base">Le mie prenotazioni</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary px-6 py-3 text-base">Accedi per prenotare</a>
                    <a href="#calendario" class="btn-secondary px-6 py-3 text-base">Guarda il calendario</a>
                @endauth
            </div>
        </div>

        {{-- The headset: two spinning lenses showing the next free break. --}}
        <div class="animate-rise relative mx-auto w-full max-w-md [animation-delay:150ms]" aria-label="Prossima pausa libera">
            <div class="bg-lens absolute -inset-6 rounded-[3rem] opacity-30 blur-3xl dark:opacity-40" aria-hidden="true"></div>
            <div class="relative rounded-[2.75rem] bg-ink p-4 shadow-2xl shadow-iris/30 dark:bg-white/5 dark:ring-1 dark:ring-white/10">
                <div class="grid grid-cols-2 gap-3">
                    @foreach ([0, 1] as $lens)
                        <div class="relative aspect-square overflow-hidden rounded-full">
                            <div @class([
                                'animate-lens absolute -inset-1/4',
                                '[animation-direction:reverse]' => $lens === 1,
                            ]) style="background: conic-gradient(from 0deg, #7c5cff, #22d3ee, #f472b6, #7c5cff)" aria-hidden="true"></div>
                            <div class="absolute inset-[7%] flex flex-col items-center justify-center rounded-full bg-night/85 p-3 text-center text-white backdrop-blur">
                                @if ($lens === 0)
                                    <span class="text-xs text-white/60">{{ $nextFree ? 'Prossima pausa libera' : 'Nessuna pausa libera' }}</span>
                                    @if ($nextFree)
                                        <span class="font-display mt-1 text-lg leading-tight font-bold sm:text-xl">{{ $nextFree['label'] }}</span>
                                    @endif
                                @else
                                    @if ($nextFree)
                                        <span class="text-xs text-white/60 capitalize">{{ $nextFree['date']->isToday() ? 'oggi' : $nextFree['date']->translatedFormat('l j') }}</span>
                                        <span class="font-display mt-1 text-lg leading-tight font-bold sm:text-xl">{{ $nextFree['free'] }} su {{ $headsets->count() }}</span>
                                        <span class="text-xs text-white/60">visori liberi</span>
                                    @else
                                        <span class="text-xs text-white/60">nelle prossime due settimane</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mx-auto mt-3 h-2 w-16 rounded-full bg-white/15" aria-hidden="true"></div>
            </div>
        </div>
    </section>

    <section id="calendario" class="mx-auto max-w-6xl scroll-mt-24 px-4 pb-16">
        <h2 class="font-display text-2xl font-bold tracking-tight">Prenotazioni della settimana</h2>

        <x-week-calendar :calendar="$calendar" route="home" anchor="calendario" class="mt-6" />

        <p class="mt-4 text-sm text-ink/60 dark:text-white/50">
            @auth
                Clicca su una pausa libera per prenotare.
            @else
                <a href="{{ route('login') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Accedi</a> per prenotare una pausa libera.
            @endauth
        </p>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-20">
        <h2 class="font-display text-2xl font-bold tracking-tight">I visori</h2>
        <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($headsets as $headset)
                <li class="card flex items-center gap-3 p-4">
                    <x-logo class="h-5 w-auto shrink-0" />
                    <span class="min-w-0">
                        <span class="block truncate font-semibold">{{ $headset->name }}</span>
                        @if ($headset->notes)
                            <span class="block truncate text-xs text-ink/50 dark:text-white/50">{{ $headset->notes }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.app>
