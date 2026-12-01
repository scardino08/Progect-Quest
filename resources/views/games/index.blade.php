<x-layouts.app title="Giochi">
    <div class="mx-auto max-w-6xl px-4 py-12" data-games>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-4xl font-bold tracking-tight">Giochi</h1>
                <p class="mt-2 max-w-xl text-ink/60 dark:text-white/60">
                    {{ $games->count() }} {{ $games->count() === 1 ? 'gioco installato' : 'giochi installati' }} sui visori del laboratorio. Scegli un genere per filtrarli.
                </p>
            </div>
        </div>

        @if ($games->isEmpty())
            <div class="card mt-8 flex flex-col items-center gap-3 p-10 text-center">
                <x-logo class="h-9 w-auto opacity-60" />
                <p class="text-ink/60 dark:text-white/60">Non ci sono ancora giochi nell'elenco.</p>
            </div>
        @else
            @php($genres = $games->pluck('genre')->filter()->countBy()->sortKeys())

            <div class="mt-8 flex flex-wrap gap-2" role="group" aria-label="Filtra per genere">
                <button type="button" data-genre-filter="" aria-pressed="true" class="game-chip">
                    Tutti <span class="game-chip-count">{{ $games->count() }}</span>
                </button>
                @foreach ($genres as $genre => $count)
                    <button type="button" data-genre-filter="{{ $genre }}" aria-pressed="false" class="game-chip">
                        {{ $genre }} <span class="game-chip-count">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-game-grid>
                @foreach ($games as $game)
                    @php($look = $game->look())
                    <li data-game data-genre="{{ $game->genre }}"
                        class="game-card animate-rise"
                        style="--from: {{ $look['from'] }}; --to: {{ $look['to'] }}; animation-delay: {{ min($loop->index, 8) * 70 }}ms; view-transition-name: game-{{ $game->id }};">
                        <article class="game-card-inner card h-full overflow-hidden">
                            <div class="game-cover relative aspect-[16/10] overflow-hidden" @unless ($game->imageUrl()) aria-hidden="true" @endunless>
                                @if ($game->imageUrl())
                                    <img src="{{ $game->imageUrl() }}" alt="{{ $game->name }}" loading="lazy" decoding="async" class="game-image absolute inset-0 size-full object-cover">
                                    <span class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/40 to-transparent"></span>
                                @else
                                <span class="game-orb game-orb-a"></span>
                                <span class="game-orb game-orb-b"></span>
                                <svg class="game-icon absolute top-1/2 left-1/2 size-20 text-white drop-shadow-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $look['icon'] }}" />
                                </svg>
                                @endif
                                <span class="game-glare"></span>
                            </div>
                            <div class="flex flex-col gap-3 p-5">
                                @if ($game->genre)
                                    <span class="text-xs font-semibold text-ink/60 dark:text-white/60">{{ $game->genre }}</span>
                                @endif
                                <h2 class="font-display -mt-2 text-xl leading-tight font-bold">{{ $game->name }}</h2>
                                @if ($game->description)
                                    <p class="text-sm leading-relaxed text-ink/70 dark:text-white/70">{{ $game->description }}</p>
                                @endif
                                <div class="mt-auto flex flex-wrap gap-2 pt-1">
                                    @foreach ($game->modelNames() as $modelName)
                                        <span class="rounded-full border border-ink/10 px-2.5 py-1 text-xs font-semibold dark:border-white/15">{{ $modelName }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
