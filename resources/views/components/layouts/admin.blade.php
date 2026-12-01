@props(['title'])

<x-layouts.app :title="$title.' – Amministrazione'">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <p class="text-sm text-ink/50 dark:text-white/50">Amministrazione</p>
        <h1 class="font-display mt-1 text-3xl font-bold tracking-tight">{{ $title }}</h1>

        <nav class="mt-6 flex flex-wrap gap-x-6 gap-y-2 border-b border-ink/10 text-sm text-ink/60 dark:border-white/10 dark:text-white/60">
            @foreach (['admin.dashboard' => 'Panoramica', 'admin.breaks.index' => 'Pause', 'admin.bookings' => 'Prenotazioni', 'admin.games.index' => 'Giochi', 'admin.classes.index' => 'Classi', 'admin.headsets.index' => 'Visori', 'admin.users.index' => 'Utenti'] as $route => $label)
                <a href="{{ route($route) }}" @class([
                    '-mb-px border-b-2 pb-3',
                    'border-iris font-semibold text-ink dark:text-white' => request()->routeIs($route),
                    'border-transparent hover:text-ink dark:hover:text-white' => ! request()->routeIs($route),
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($errors->any())
            <div class="mt-6 animate-pop rounded-2xl border border-rose-300/60 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-200">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-6">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
