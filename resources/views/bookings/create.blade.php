<x-layouts.app title="Prenota">
    <div class="mx-auto max-w-xl px-4 py-10">
        <a href="{{ route('calendar', ['settimana' => $weekStart->toDateString()]) }}" class="text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100">&larr; Torna al calendario</a>

        <h1 class="mt-4 text-2xl font-semibold">Prenota</h1>
        <p class="mt-1 text-zinc-600 dark:text-zinc-400">
            <span class="capitalize">{{ $date->translatedFormat('l j F Y') }}</span>, {{ $slotLabel }}
        </p>

        <form method="POST" action="{{ route('bookings.store') }}" class="card mt-6 p-6">
            @csrf
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <input type="hidden" name="slot" value="{{ $slot }}">

            <fieldset>
                <legend class="text-sm font-medium">Scegli i visori</legend>
                <div class="mt-3 flex flex-col gap-2">
                    @foreach ($headsets as $headset)
                        @php($taken = $takenIds->contains($headset->id))
                        <label @class([
                            'flex items-center gap-3 rounded-md border p-3',
                            'border-zinc-200 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800' => ! $taken,
                            'border-zinc-100 text-zinc-400 dark:border-zinc-800 dark:text-zinc-600' => $taken,
                        ])>
                            <input type="checkbox" name="headsets[]" value="{{ $headset->id }}" class="size-4"
                                   @checked(in_array($headset->id, old('headsets', [])))
                                   @disabled($taken)>
                            <span class="grow">
                                {{ $headset->name }}
                                @if ($headset->notes)
                                    <span class="block text-xs text-zinc-500">{{ $headset->notes }}</span>
                                @endif
                            </span>
                            <span class="text-xs">{{ $taken ? 'Già prenotato' : 'Libero' }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            @if ($errors->any())
                <div class="mt-4 text-sm text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="btn-primary mt-6 w-full">Conferma prenotazione</button>
        </form>
    </div>
</x-layouts.app>
