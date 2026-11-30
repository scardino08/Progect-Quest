<x-layouts.app>
    <section class="mx-auto max-w-5xl px-4 py-16 text-center">
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">Prenota un visore</h1>
        <p class="mx-auto mt-4 max-w-2xl text-zinc-600 dark:text-zinc-400">
            Sono disponibili {{ $headsets->count() }} visori Meta Quest.
            Scegli il giorno e la fascia oraria in cui ti servono e prenotali in pochi passaggi.
        </p>
        <div class="mt-8">
            @auth
                <a href="{{ route('calendar') }}" class="btn-primary px-5 py-2.5">Apri il calendario</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary px-5 py-2.5">Accedi per prenotare</a>
            @endauth
        </div>
    </section>

    <section id="calendario" class="mx-auto max-w-6xl scroll-mt-6 px-4 pb-16">
        <h2 class="text-xl font-semibold">Prenotazioni della settimana</h2>

        <x-week-calendar :calendar="$calendar" route="home" anchor="calendario" class="mt-4" />

        <p class="mt-4 text-sm text-zinc-500">
            @auth
                Clicca su una fascia libera per prenotare.
            @else
                <a href="{{ route('login') }}" class="font-medium text-zinc-900 underline dark:text-zinc-100">Accedi</a> per prenotare una fascia libera.
            @endauth
        </p>
    </section>

    <section class="mx-auto max-w-5xl px-4 pb-16">
        <h2 class="text-xl font-semibold">I visori</h2>
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($headsets as $headset)
                <div class="card flex flex-col gap-3 p-5">
                    <span class="text-xs uppercase tracking-wide text-zinc-500">Visore</span>
                    <span class="text-lg font-medium">{{ $headset->name }}</span>
                    @if ($headset->notes)
                        <span class="text-sm text-zinc-500">{{ $headset->notes }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="border-t border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="mx-auto grid max-w-5xl gap-8 px-4 py-12 sm:grid-cols-3">
            <div>
                <h3 class="font-medium">1. Accedi</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Con il tuo account della scuola.</p>
            </div>
            <div>
                <h3 class="font-medium">2. Scegli data e orario</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Nel calendario vedi subito quanti visori sono liberi.</p>
            </div>
            <div>
                <h3 class="font-medium">3. Scegli i visori</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Uno o più, e la prenotazione è registrata a tuo nome.</p>
            </div>
        </div>
    </section>
</x-layouts.app>
