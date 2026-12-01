<x-layouts.app title="Pause">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="font-display text-3xl font-bold tracking-tight">Pause</h1>
        <p class="mt-2 text-ink/60 dark:text-white/60">Le pause in cui si possono usare i visori, prenotate dall'amministratore. Scegli la tua classe e prenota un visore.</p>

        <x-class-picker :classes="$classes" :selected="$schoolClass" route="breaks.index" class="mt-8" />

        <x-break-list :board="$board" class="mt-8" />
    </div>
</x-layouts.app>
