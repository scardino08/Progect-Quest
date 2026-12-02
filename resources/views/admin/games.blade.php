<x-layouts.admin title="Giochi">
    <p class="text-ink/60 dark:text-white/60">
        I giochi che compaiono nella pagina Giochi, visibile a tutti. Come immagine usa uno screenshot fatto con il visore o una foto vostra:
        le immagini ufficiali dei giochi sono protette da copyright.
    </p>

    @php($models = \App\Models\Headset::models())

    <datalist id="generi">
        @foreach (array_keys(\App\Models\Game::GENRES) as $genre)
            <option value="{{ $genre }}">
        @endforeach
    </datalist>

    @if ($games->isNotEmpty())
        <ul class="mt-6 grid gap-3">
            @foreach ($games as $game)
                <li class="card p-4">
                    <form method="POST" action="{{ route('admin.games.update', $game) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_0.8fr_2fr_auto_auto] lg:items-end">
                        @csrf
                        @method('PUT')
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="text-ink/50 dark:text-white/50">Nome</span>
                            <input name="name" value="{{ $game->name }}" required maxlength="100" class="input font-semibold">
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="text-ink/50 dark:text-white/50">Genere</span>
                            <input name="genre" value="{{ $game->genre }}" maxlength="40" list="generi" class="input">
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="text-ink/50 dark:text-white/50">Descrizione</span>
                            <input name="description" value="{{ $game->description }}" maxlength="500" class="input">
                        </label>
                        <fieldset class="flex flex-wrap gap-3 pb-2 text-sm">
                            <legend class="sr-only">Funziona su</legend>
                            @foreach ($models as $key => $model)
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" name="models[]" value="{{ $key }}" class="size-4 accent-iris" @checked(in_array($key, $game->models ?? []))>
                                    {{ $model['name'] }}
                                </label>
                            @endforeach
                        </fieldset>
                        <div class="flex gap-2">
                            <button type="submit" class="btn-secondary">Salva</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 sm:col-span-full">
                            @if ($game->imageUrl())
                                <img src="{{ $game->imageUrl() }}" alt="" class="h-16 w-28 rounded-xl object-cover">
                            @endif
                            <label class="flex flex-col gap-1 text-sm">
                                <span class="text-ink/50 dark:text-white/50">{{ $game->imageUrl() ? 'Cambia immagine' : 'Immagine' }} (JPG, PNG o WebP, max 4 MB)</span>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-sm file:mr-3 file:rounded-full file:border-0 file:bg-iris/10 file:px-3 file:py-1.5 file:font-semibold file:text-iris">
                            </label>
                            @if ($game->imageUrl())
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="remove_image" value="1" class="size-4 accent-iris">
                                    Togli immagine
                                </label>
                            @endif
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.games.destroy', $game) }}" class="mt-2 text-right"
                          onsubmit="return confirm(@js('Eliminare '.$game->name.'?'))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="min-h-11 px-1 text-sm font-medium text-rose-600 hover:underline dark:text-rose-300">Elimina</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="font-display mt-10 text-xl font-bold tracking-tight">Aggiungi un gioco</h2>
    <form method="POST" action="{{ route('admin.games.store') }}" enctype="multipart/form-data" class="card mt-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_0.8fr_2fr_auto_auto] lg:items-end">
        @csrf
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Nome</span>
            <input name="name" required maxlength="100" class="input" value="{{ old('name') }}">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Genere</span>
            <input name="genre" maxlength="40" list="generi" class="input" value="{{ old('genre') }}">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-ink/50 dark:text-white/50">Descrizione</span>
            <input name="description" maxlength="500" class="input" value="{{ old('description') }}" placeholder="Di cosa si tratta, in una frase">
        </label>
        <fieldset class="flex flex-wrap gap-3 pb-2 text-sm">
            <legend class="sr-only">Funziona su</legend>
            @foreach ($models as $key => $model)
                <label class="flex items-center gap-1.5">
                    <input type="checkbox" name="models[]" value="{{ $key }}" class="size-4 accent-iris" @checked(in_array($key, old('models', array_keys($models))))>
                    {{ $model['name'] }}
                </label>
            @endforeach
        </fieldset>
        <button type="submit" class="btn-primary">Aggiungi</button>
        <label class="flex flex-col gap-1 text-sm sm:col-span-full">
            <span class="text-ink/50 dark:text-white/50">Immagine (facoltativa: JPG, PNG o WebP, max 4 MB)</span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-sm file:mr-3 file:rounded-full file:border-0 file:bg-iris/10 file:px-3 file:py-1.5 file:font-semibold file:text-iris">
        </label>
    </form>
</x-layouts.admin>
