@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#7c5cff">
    <title>{{ $title ? $title.' – ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Unbounded:wght@500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans text-ink antialiased dark:text-white">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b border-white/60 bg-mist/70 backdrop-blur-xl dark:border-white/5 dark:bg-night/70">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3">
                <a href="{{ route('home') }}" class="group flex items-center gap-3">
                    <x-logo class="h-7 w-auto transition-transform duration-300 group-hover:-rotate-6" />
                    <span class="font-display text-base font-bold tracking-tight">{{ config('app.name') }}</span>
                </a>
                <nav class="flex flex-wrap items-center gap-1 text-sm">
                    @auth
                        <x-nav-link route="calendar">Calendario</x-nav-link>
                        <x-nav-link route="bookings.index">Le mie prenotazioni</x-nav-link>
                        @can('admin')
                            <x-nav-link route="admin.dashboard" active="admin.*">Amministrazione</x-nav-link>
                        @endcan
                        <span class="ml-2 flex items-center gap-2 rounded-full border border-ink/10 bg-white/60 py-1 pr-1 pl-3 dark:border-white/10 dark:bg-white/5">
                            <span class="font-medium">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-full px-3 py-1 text-ink/60 transition hover:bg-ink/5 hover:text-ink dark:text-white/60 dark:hover:bg-white/10 dark:hover:text-white">Esci</button>
                            </form>
                        </span>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary py-2">Accedi</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="grow">
            @if (session('status') || session('error'))
                <div class="mx-auto max-w-6xl px-4 pt-6">
                    @if (session('status'))
                        <p class="animate-pop flex items-center gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50/80 px-4 py-3 text-sm font-medium text-emerald-800 backdrop-blur dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.86-9.86a.75.75 0 0 0-1.22-.88l-3.24 4.5-1.6-1.6a.75.75 0 1 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.09l3.73-5.24Z" clip-rule="evenodd"/></svg>
                            {{ session('status') }}
                        </p>
                    @endif
                    @if (session('error'))
                        <p class="animate-pop flex items-center gap-3 rounded-2xl border border-rose-300/60 bg-rose-50/80 px-4 py-3 text-sm font-medium text-rose-700 backdrop-blur dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-200">
                            <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                            {{ session('error') }}
                        </p>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="py-8 text-center text-sm text-ink/50 dark:text-white/40">
            {{ config('app.name') }}, laboratorio VR – {{ date('Y') }}
        </footer>
    </div>
</body>
</html>
