<x-layouts.app>
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-14 pb-16 lg:grid-cols-[1.1fr_1fr] lg:pt-20">
        <div class="animate-rise">
            <h1 class="font-display text-4xl leading-[1.02] font-extrabold tracking-tight text-balance [font-stretch:125%] sm:text-6xl">
                Visori VR per le pause di laboratorio
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink/70 dark:text-white/70">
                L'amministratore prenota le pause del laboratorio; tu prenoti uno dei {{ $headsets->count() }} Meta Quest per una di quelle pause.
                Scegli la tua classe, trova una pausa libera e prenota il visore: ti viene assegnato a caso.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    @can('book-headsets')
                        <a href="#pause" class="btn-primary px-6 py-3 text-base">Prenota un visore</a>
                        <a href="{{ route('loans.create') }}" class="btn-secondary px-6 py-3 text-base">Porta a casa un visore</a>
                    @else
                        <a href="{{ route('admin.breaks.index') }}" class="btn-primary px-6 py-3 text-base">Prenota una pausa</a>
                        <a href="{{ route('admin.bookings') }}" class="btn-secondary px-6 py-3 text-base">Vedi chi ha prenotato</a>
                    @endcan
                @else
                    <a href="{{ route('login') }}" class="btn-primary px-6 py-3 text-base">Accedi per prenotare</a>
                    <a href="#pause" class="btn-secondary px-6 py-3 text-base">Guarda le pause</a>
                @endauth
            </div>
        </div>

        {{-- A 3D headset, with the next free break below it. --}}
        <div class="animate-rise relative mx-auto w-full max-w-lg [animation-delay:150ms]">
            <div class="hero-headset relative aspect-[5/4]" data-headset-hero="quest-3" role="img" aria-label="Modello 3D di un visore Meta Quest 3 che ruota">
                <div class="hero-headset-placeholder absolute inset-0 flex items-center justify-center" aria-hidden="true">
                    <x-logo class="h-16 w-auto animate-pulse opacity-60" />
                </div>
                <p data-viewer-fallback class="absolute inset-0 hidden items-center justify-center p-6 text-center text-sm text-ink/60 [&:not(.hidden)]:flex dark:text-white/60">
                    Anteprima 3D non disponibile su questo dispositivo.
                </p>
            </div>

            <div class="post-it relative mx-auto -mt-6 flex max-w-xs items-center gap-4 px-5 py-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 border-current" aria-hidden="true">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                @if ($nextFree)
                    <div>
                        <p class="text-xs text-[#000]/70">Prossima pausa libera{{ $schoolClass ? ', '.$schoolClass->name : '' }}</p>
                        <p class="font-display text-lg leading-tight font-bold">
                            {{ $nextFree['session']->label() }}
                            <span class="text-sm font-semibold text-[#000]/70">{{ $nextFree['session']->date->isToday() ? 'oggi' : $nextFree['session']->date->translatedFormat('l j') }}</span>
                        </p>
                        <p class="text-xs text-[#000]/70">{{ $nextFree['free'] }} su {{ $headsets->count() }} visori liberi</p>
                    </div>
                @else
                    <div>
                        <p class="text-xs text-[#000]/70">Prossima pausa libera</p>
                        <p class="font-semibold">Nessuna pausa libera in programma</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section id="pause" class="mx-auto max-w-6xl scroll-mt-24 px-4 pb-16">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="font-display text-2xl font-bold tracking-tight">Prossime pause</h2>
            @if ($hasMoreBreaks)
                <a href="{{ route('breaks.index') }}" class="inline-flex min-h-11 items-center font-semibold text-iris underline-offset-4 hover:underline">Tutte le pause</a>
            @endif
        </div>

        <x-class-picker :classes="$classes" :selected="$schoolClass" route="home" anchor="pause" class="mt-6" />

        <x-break-list :board="$board" class="mt-6" />

        @guest
            <p class="mt-4 text-sm text-ink/60 dark:text-white/50">
                <a href="{{ route('login') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Accedi</a> per prenotare un visore.
            </p>
        @endguest
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-20">
        <h2 class="font-display text-2xl font-bold tracking-tight">I visori</h2>
        <p class="mt-2 text-ink/60 dark:text-white/60">Scegli un modello per vederlo in 3D.</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($models as $model)
                <button type="button" data-open-dialog="modello-{{ $model['key'] }}" aria-haspopup="dialog"
                        class="card group flex flex-wrap items-center gap-4 p-4 text-left transition duration-150 hover:border-iris sm:flex-nowrap sm:gap-5 sm:p-5">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-md border border-ink/15 sm:size-16 dark:border-white/15">
                        <x-logo class="h-7 w-auto" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="font-display block text-lg font-bold">{{ $model['name'] }}</span>
                        <span class="block text-sm text-ink/60 dark:text-white/60">
                            {{ $model['count'] === 1 ? '1 visore' : $model['count'].' visori' }} nel laboratorio
                        </span>
                    </span>
                    <span class="flex min-h-11 w-full items-center justify-center rounded-md border border-ink/20 px-3 text-sm font-bold whitespace-nowrap text-iris transition group-hover:border-iris sm:w-auto dark:border-white/20">
                        Vedi in 3D
                    </span>
                </button>
            @endforeach
        </div>

        @foreach ($models as $model)
            <dialog id="modello-{{ $model['key'] }}" aria-labelledby="modello-{{ $model['key'] }}-titolo"
                    class="m-auto w-[min(34rem,calc(100%-2rem))] bg-transparent p-0 text-ink backdrop:bg-night/60 backdrop:backdrop-blur-sm open:animate-pop dark:text-white">
                <div class="card overflow-hidden bg-mist dark:bg-night">
                    <div class="flex items-center justify-between gap-4 px-5 pt-4">
                        <h3 id="modello-{{ $model['key'] }}-titolo" class="font-display text-lg font-bold">{{ $model['name'] }}</h3>
                        <form method="dialog">
                            <button type="submit" class="btn-secondary size-9 p-0" aria-label="Chiudi" autofocus>
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                            </button>
                        </form>
                    </div>

                    <div class="relative mx-5 mt-4 aspect-[4/3] overflow-hidden rounded-md border border-ink/10 bg-[linear-gradient(var(--grid-line)_1px,transparent_1px),linear-gradient(90deg,var(--grid-line)_1px,transparent_1px)] bg-[size:24px_24px] dark:border-white/10"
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
