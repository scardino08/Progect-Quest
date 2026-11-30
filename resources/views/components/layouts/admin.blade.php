@props(['title'])

<x-layouts.app :title="$title.' · Amministrazione'">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <p class="text-sm text-zinc-500">Amministrazione</p>
        <h1 class="mt-1 text-2xl font-semibold">{{ $title }}</h1>

        <nav class="mt-6 flex gap-6 border-b border-zinc-200 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
            @foreach (['admin.bookings' => 'Prenotazioni', 'admin.headsets.index' => 'Visori', 'admin.users.index' => 'Utenti'] as $route => $label)
                <a href="{{ route($route) }}" @class([
                    '-mb-px border-b-2 pb-3',
                    'border-zinc-900 font-medium text-zinc-900 dark:border-zinc-100 dark:text-zinc-100' => request()->routeIs($route),
                    'border-transparent hover:text-zinc-900 dark:hover:text-zinc-100' => ! request()->routeIs($route),
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($errors->any())
            <div class="mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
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
