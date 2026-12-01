<x-layouts.app title="Giochi">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="font-display text-3xl font-bold tracking-tight">Giochi</h1>
        <p class="mt-2 text-ink/60 dark:text-white/60">I giochi installati sui visori del laboratorio, con i modelli su cui funzionano.</p>

        @if ($games->isEmpty())
            <div class="card mt-8 flex flex-col items-center gap-3 p-10 text-center">
                <x-logo class="h-9 w-auto opacity-60" />
                <p class="text-ink/60 dark:text-white/60">Non ci sono ancora giochi nell'elenco.</p>
            </div>
        @else
            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($games as $game)
                    <li class="card flex flex-col gap-3 p-5">
                        <h2 class="font-display text-lg font-bold">{{ $game->name }}</h2>
                        @if ($game->description)
                            <p class="text-sm leading-relaxed text-ink/70 dark:text-white/70">{{ $game->description }}</p>
                        @endif
                        <div class="mt-auto flex flex-wrap gap-2 pt-1">
                            @foreach ($game->modelNames() as $modelName)
                                <span class="rounded-full bg-iris/10 px-2.5 py-1 text-xs font-semibold text-iris dark:bg-iris/20 dark:text-white">{{ $modelName }}</span>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
