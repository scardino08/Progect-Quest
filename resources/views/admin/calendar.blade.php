<x-layouts.admin title="Calendario">
    <p class="text-ink/60 dark:text-white/60">Chi ha prenotato ogni visore, pausa per pausa. Le prenotazioni si annullano dalla scheda Prenotazioni.</p>

    <x-week-calendar :calendar="$calendar" route="admin.calendar" class="mt-6" />
</x-layouts.admin>
