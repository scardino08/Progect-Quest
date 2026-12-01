<x-layouts.app>
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-14 pb-16 lg:grid-cols-[1.1fr_1fr] lg:pt-20">
        <div class="animate-rise">
            <h1 class="font-display text-4xl leading-[1.1] font-bold tracking-tight text-balance sm:text-5xl">
                Visori VR per le pause di laboratorio
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink/70 dark:text-white/70">
                Durante le pause decise dal laboratorio puoi usare uno dei {{ $headsets->count() }} Meta Quest per quella pausa.
                Scegli la tua classe, guarda quali pause sono in programma e prenota: il visore ti viene assegnato a caso.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <a href="#pause" class="btn-primary px-6 py-3 text-base">Prenota una pausa</a>
                    <a href="{{ route('loans.create') }}" class="btn-secondary px-6 py-3 text-base">Porta a casa un visore</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary px-6 py-3 text-base">Accedi per prenotare</a>
                    <a href="#pause" class="btn-secondary px-6 py-3 text-base">Guarda le pause</a>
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
                                        <span class="font-display mt-1 text-lg leading-tight font-bold sm:text-xl">{{ $nextFree['session']->label() }}</span>
                                    @endif
                                @else
                                    @if ($nextFree)
                                        <span class="text-xs text-white/60 capitalize">{{ $nextFree['session']->date->isToday() ? 'oggi' : $nextFree['session']->date->translatedFormat('l j') }}</span>
                                        <span class="font-display mt-1 text-lg leading-tight font-bold sm:text-xl">{{ $nextFree['free'] }} su {{ $headsets->count() }}</span>
                                        <span class="text-xs text-white/60">visori liberi</span>
                                    @else
                                        <span class="text-xs text-white/60">in programma</span>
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

    <section id="pause" class="mx-auto max-w-6xl scroll-mt-24 px-4 pb-16">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="font-display text-2xl font-bold tracking-tight">Prossime pause</h2>
            @if ($hasMoreBreaks)
                <a href="{{ route('breaks.index') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Tutte le pause</a>
            @endif
        </div>

        <x-class-picker :classes="$classes" :selected="$schoolClass" route="home" anchor="pause" class="mt-6" />

        <x-break-list :board="$board" class="mt-6" />

        @guest
            <p class="mt-4 text-sm text-ink/60 dark:text-white/50">
                <a href="{{ route('login') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Accedi</a> per prenotare una pausa.
            </p>
        @endguest
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-20">
        <h2 class="font-display text-2xl font-bold tracking-tight">I visori</h2>
        <p class="mt-2 text-ink/60 dark:text-white/60">Scegli un modello per vederlo in 3D.</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($models as $model)
                <button type="button" data-open-dialog="modello-{{ $model['key'] }}" aria-haspopup="dialog"
                        class="card group flex items-center gap-5 p-5 text-left transition duration-200 hover:-translate-y-0.5 hover:border-iris/50 hover:shadow-xl hover:shadow-iris/15">
                    <span class="bg-lens flex size-16 shrink-0 items-center justify-center rounded-2xl shadow-lg shadow-iris/25 transition-transform duration-300 group-hover:rotate-6">
                        <x-logo class="h-6 w-auto brightness-0 invert" />
                    </span>
                    <span class="grow">
                        <span class="font-display block text-lg font-bold">{{ $model['name'] }}</span>
                        <span class="block text-sm text-ink/60 dark:text-white/60">
                            {{ $model['count'] === 1 ? '1 visore' : $model['count'].' visori' }} nel laboratorio
                        </span>
                    </span>
                    <span class="rounded-full border border-ink/10 px-3 py-1.5 text-sm font-semibold transition group-hover:border-iris group-hover:bg-iris group-hover:text-white dark:border-white/15">
                        Vedi in 3D
                    </span>
                </button>
            @endforeach
        </div>

        @foreach ($models as $model)
            <dialog id="modello-{{ $model['key'] }}" aria-labelledby="modello-{{ $model['key'] }}-titolo"
                    class="m-auto w-[min(34rem,calc(100%-2rem))] bg-transparent p-0 text-ink backdrop:bg-night/60 backdrop:backdrop-blur-sm open:animate-pop dark:text-white">
                <div class="card overflow-hidden bg-white/90 dark:bg-night/90">
                    <div class="flex items-center justify-between gap-4 px-5 pt-4">
                        <h3 id="modello-{{ $model['key'] }}-titolo" class="font-display text-lg font-bold">{{ $model['name'] }}</h3>
                        <form method="dialog">
                            <button type="submit" class="btn-secondary size-9 p-0" aria-label="Chiudi" autofocus>
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                            </button>
                        </form>
                    </div>

                    <div class="relative mx-5 mt-4 aspect-[4/3] overflow-hidden rounded-2xl bg-gradient-to-br from-iris/15 via-lumen/10 to-flare/15"
                         data-headset-viewer="{{ $model['key'] }}">
                        <p data-viewer-fallback class="absolute inset-0 hidden items-center justify-center p-6 text-center text-sm text-ink/60 [&:not(.hidden)]:flex dark:text-white/60">
                            Anteprima 3D non disponibile su questo dispositivo.
                        </p>
                        <span class="pointer-events-none absolute bottom-2 left-1/2 -translate-x-1/2 rounded-full bg-white/70 px-3 py-1 text-xs text-ink/60 backdrop-blur dark:bg-night/70 dark:text-white/60">
                            Trascina per ruotare
                        </span>
                    </div>

                    <div class="px-5 pt-4 pb-5">
                        <p class="text-sm leading-relaxed text-ink/80 dark:text-white/80">{{ $model['description'] }}</p>
                        <ul class="mt-3 grid gap-1.5 text-sm text-ink/60 dark:text-white/60">
                            @foreach ($model['specs'] as $spec)
                                <li class="flex gap-2">
                                    <span class="bg-lens mt-1.5 size-1.5 shrink-0 rounded-full"></span>
                                    {{ $spec }}
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-4 text-sm font-semibold">
                            {{ $model['count'] === 1 ? '1 visore' : $model['count'].' visori' }} nel laboratorio
                        </p>
                    </div>
                </div>
            </dialog>
        @endforeach
    </section>
</x-layouts.app>
