<x-layouts.app title="Prenota">
    <div class="mx-auto max-w-xl px-4 py-12">
        <a href="{{ route('calendar', ['settimana' => $weekStart->toDateString()]) }}" class="inline-flex items-center gap-1 text-sm font-medium text-ink/60 transition hover:text-iris dark:text-white/60">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            Torna al calendario
        </a>

        <div class="card animate-rise relative mt-6 overflow-hidden">
            <div class="bg-lens px-6 py-6 text-white">
                <p class="text-sm text-white/80">Pausa</p>
                <p class="font-display mt-1 text-3xl font-bold">{{ $slotLabel }}</p>
                <p class="mt-1 capitalize">{{ $date->translatedFormat('l j F Y') }}</p>
            </div>

            <form method="POST" action="{{ route('bookings.store') }}" class="p-6">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="slot" value="{{ $slot }}">

                <fieldset>
                    <legend class="font-semibold">Scegli i visori</legend>
                    <div class="mt-4 grid gap-2.5">
                        @foreach ($headsets as $headset)
                            @php($taken = $takenIds->contains($headset->id))
                            <label @class([
                                'flex items-center gap-4 rounded-2xl border p-4 transition duration-200',
                                'cursor-pointer border-ink/10 bg-white/60 hover:border-iris/50 has-[:checked]:border-iris has-[:checked]:bg-iris/10 has-[:checked]:shadow-lg has-[:checked]:shadow-iris/20 dark:border-white/10 dark:bg-white/5 dark:has-[:checked]:bg-iris/20' => ! $taken,
                                'cursor-not-allowed border-transparent bg-ink/[0.03] text-ink/40 dark:bg-white/[0.03] dark:text-white/30' => $taken,
                            ])>
                                <input type="checkbox" name="headsets[]" value="{{ $headset->id }}" class="peer size-5 accent-iris"
                                       @checked(in_array($headset->id, old('headsets', [])))
                                       @disabled($taken)>
                                <span class="grow">
                                    <span class="block font-semibold">{{ $headset->name }}</span>
                                    @if ($headset->notes)
                                        <span class="block text-sm text-ink/50 dark:text-white/50">{{ $headset->notes }}</span>
                                    @endif
                                </span>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-ink/5 dark:bg-white/5' => $taken,
                                    'bg-lumen/15 text-cyan-700 peer-checked:bg-iris peer-checked:text-white dark:text-lumen dark:peer-checked:text-white' => ! $taken,
                                ])>{{ $taken ? 'Già prenotato' : 'Libero' }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($errors->any())
                    <div class="animate-pop mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-400/10 dark:text-rose-200">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <button type="submit" class="btn-primary mt-6 w-full py-3 text-base">Conferma prenotazione</button>
            </form>
        </div>
    </div>
</x-layouts.app>
