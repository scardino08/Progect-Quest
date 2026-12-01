<x-layouts.admin title="Visori">
    <p class="mb-6 text-ink/60 dark:text-white/60">{{ $headsets->count() }} visori su {{ $maxHeadsets }}.</p>
    <div class="card divide-y divide-ink/10 dark:divide-white/10">
        @foreach ($headsets as $headset)
            <form method="POST" action="{{ route('admin.headsets.update', $headset) }}" class="flex flex-wrap items-end gap-3 p-4">
                @csrf
                @method('PUT')
                <label class="flex flex-col gap-1 text-sm">
                    <span class="text-ink/50 dark:text-white/50">Nome</span>
                    <input name="name" value="{{ $headset->name }}" required maxlength="100" class="input">
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="text-ink/50 dark:text-white/50">Modello</span>
                    <select name="model" class="input">
                        <option value="">Non indicato</option>
                        @foreach (\App\Models\Headset::models() as $key => $model)
                            <option value="{{ $key }}" @selected($headset->model === $key)>{{ $model['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex grow flex-col gap-1 text-sm">
                    <span class="text-ink/50 dark:text-white/50">Note</span>
                    <input name="notes" value="{{ $headset->notes }}" maxlength="255" placeholder="Es. controller destro da sostituire" class="input">
                </label>
                <label class="flex items-center gap-2 py-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-iris" @checked($headset->is_active)>
                    Prenotabile
                </label>
                <button type="submit" class="btn-secondary">Salva</button>
                <span class="w-full text-xs text-ink/50 dark:text-white/50">
                    {{ $headset->bookings_count }} prenotazioni in programma
                    @unless ($headset->is_active)
                        · non prenotabile, non viene assegnato a nessuno
                    @endunless
                </span>
            </form>
        @endforeach
    </div>

    @if ($headsets->count() >= $maxHeadsets)
        <p class="mt-6 text-sm text-ink/60 dark:text-white/60">
            Il laboratorio ha al massimo {{ $maxHeadsets }} visori e ci sono tutti. Se ne sostituisci uno, modifica il suo nome e modello qui sopra.
        </p>
    @else
        <h2 class="font-display mt-10 text-xl font-bold tracking-tight">Aggiungi un visore</h2>
        <form method="POST" action="{{ route('admin.headsets.store') }}" class="card mt-4 flex flex-wrap items-end gap-3 p-4">
            @csrf
            <label class="flex flex-col gap-1 text-sm">
                <span class="text-ink/50 dark:text-white/50">Nome</span>
                <input name="name" required maxlength="100" placeholder="Meta Quest 3 n. 5" class="input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="text-ink/50 dark:text-white/50">Modello</span>
                <select name="model" class="input">
                    <option value="">Non indicato</option>
                    @foreach (\App\Models\Headset::models() as $key => $model)
                        <option value="{{ $key }}" @selected('quest-3' === $key)>{{ $model['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex grow flex-col gap-1 text-sm">
                <span class="text-ink/50 dark:text-white/50">Note</span>
                <input name="notes" maxlength="255" class="input">
            </label>
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn-primary">Aggiungi</button>
        </form>
    @endif
</x-layouts.admin>
