@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fcfcfb" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
    <title>{{ $title ? $title.' – ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@100..125,600..800&family=Atkinson+Hyperlegible+Next:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans text-ink antialiased dark:text-white">
    <div class="relative z-10 flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b-2 border-black bg-mist dark:border-marker dark:bg-night">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3">
                <a href="{{ route('home') }}" class="group flex items-center gap-3">
                    <x-logo class="h-7 w-auto" />
                    <span class="font-display text-lg font-extrabold tracking-tight [font-stretch:125%]">{{ config('app.name') }}</span>
                </a>
                <nav class="flex flex-wrap items-center gap-1 text-sm">
                    <x-nav-link route="games.index">Giochi</x-nav-link>
                    @auth
                        @can('book-headsets')
                            <x-nav-link route="bookings.index">Le mie prenotazioni</x-nav-link>
                        @endcan
                        @can('admin')
                            <x-nav-link route="admin.dashboard" active="admin.*">Amministrazione</x-nav-link>
                        @endcan
                        <span class="ml-2 flex items-center gap-2 border-l border-ink/20 pl-3 dark:border-white/20">
                            <span class="leading-tight">
                                <span class="block font-medium">{{ auth()->user()->name }}</span>
                                <span class="block text-xs text-ink/55 dark:text-white/55">{{ auth()->user()->roleLabel() }}</span>
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-md px-3 py-1 text-ink/60 underline-offset-4 transition hover:text-ink hover:underline dark:text-white/60 dark:hover:text-white">Esci</button>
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
                        <p class="animate-pop flex items-center gap-3 rounded-md border-l-4 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.86-9.86a.75.75 0 0 0-1.22-.88l-3.24 4.5-1.6-1.6a.75.75 0 1 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.09l3.73-5.24Z" clip-rule="evenodd"/></svg>
                            {{ session('status') }}
                        </p>
                    @endif
                    @if (session('error'))
                        <p class="animate-pop flex items-center gap-3 rounded-md border-l-4 border-rose-600 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-200">
                            <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                            {{ session('error') }}
                        </p>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="mx-auto w-full max-w-6xl border-t border-ink/15 px-4 py-6 text-sm text-ink/55 dark:border-white/15 dark:text-white/45">
            {{ config('app.name') }}, il laboratorio VR della scuola. {{ date('Y') }}
        </footer>
    </div>
</body>
</html>
