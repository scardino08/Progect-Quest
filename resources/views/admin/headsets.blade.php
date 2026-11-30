<x-layouts.admin title="Visori">
    <div class="card divide-y divide-zinc-200 dark:divide-zinc-800">
        @foreach ($headsets as $headset)
            <form method="POST" action="{{ route('admin.headsets.update', $headset) }}" class="flex flex-wrap items-end gap-3 p-4">
                @csrf
                @method('PUT')
                <label class="flex flex-col gap-1 text-sm">
                    <span class="text-zinc-500">Nome</span>
                    <input name="name" value="{{ $headset->name }}" required maxlength="100" class="input">
                </label>
                <label class="flex grow flex-col gap-1 text-sm">
                    <span class="text-zinc-500">Note</span>
                    <input name="notes" value="{{ $headset->notes }}" maxlength="255" placeholder="Es. controller destro da sostituire" class="input">
                </label>
                <label class="flex items-center gap-2 py-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="size-4" @checked($headset->is_active)>
                    Prenotabile
                </label>
                <button type="submit" class="btn-secondary">Salva</button>
                <span class="w-full text-xs text-zinc-500">
                    {{ $headset->bookings_count }} prenotazioni in programma
                    @unless ($headset->is_active)
                        · non prenotabile, non compare nel calendario
                    @endunless
                </span>
            </form>
        @endforeach
    </div>

    <h2 class="mt-10 text-lg font-semibold">Aggiungi un visore</h2>
    <form method="POST" action="{{ route('admin.headsets.store') }}" class="card mt-4 flex flex-wrap items-end gap-3 p-4">
        @csrf
        <label class="flex flex-col gap-1 text-sm">
            <span class="text-zinc-500">Nome</span>
            <input name="name" required maxlength="100" placeholder="Meta Quest 6" class="input">
        </label>
        <label class="flex grow flex-col gap-1 text-sm">
            <span class="text-zinc-500">Note</span>
            <input name="notes" maxlength="255" class="input">
        </label>
        <input type="hidden" name="is_active" value="1">
        <button type="submit" class="btn-primary">Aggiungi</button>
    </form>
</x-layouts.admin>
