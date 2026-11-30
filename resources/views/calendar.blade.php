<x-layouts.app title="Calendario">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="text-2xl font-semibold">Calendario</h1>

        <x-week-calendar :calendar="$calendar" route="calendar" class="mt-4" />

        <p class="mt-4 text-sm text-zinc-500">
            Clicca su una fascia libera per prenotare. Si può prenotare fino a {{ config('booking.max_days_ahead') }} giorni in anticipo.
        </p>
    </div>
</x-layouts.app>
