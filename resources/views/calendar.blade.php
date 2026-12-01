<x-layouts.app title="Calendario">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="font-display text-3xl font-bold tracking-tight">Calendario</h1>
        <p class="mt-2 text-ink/60 dark:text-white/60">
            Clicca su una pausa libera per prenotare. Si può prenotare fino a {{ config('booking.max_days_ahead') }} giorni in anticipo.
        </p>

        <x-class-picker :classes="$classes" :selected="$calendar->schoolClass" route="calendar" class="mt-8" />

        <x-week-calendar :calendar="$calendar" route="calendar" class="mt-6" />
    </div>
</x-layouts.app>
