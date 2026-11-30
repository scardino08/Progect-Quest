@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                <a href="{{ route('home') }}" class="text-lg font-semibold">{{ config('app.name') }}</a>
                <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                    @auth
                        <x-nav-link route="calendar">Calendario</x-nav-link>
                        <x-nav-link route="bookings.index">Le mie prenotazioni</x-nav-link>
                        @can('admin')
                            <x-nav-link route="admin.bookings" active="admin.*">Amministrazione</x-nav-link>
                        @endcan
                        <span class="flex items-center gap-2 text-zinc-900 dark:text-zinc-100">
                            @if (auth()->user()->avatar)
                                <img src="{{ auth()->user()->avatar }}" alt="" class="size-7 rounded-full" referrerpolicy="no-referrer">
                            @endif
                            {{ auth()->user()->name }}
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="hover:text-zinc-900 dark:hover:text-zinc-100">Esci</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary py-1.5">Accedi</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="grow">
            @if (session('status') || session('error'))
                <div class="mx-auto max-w-6xl px-4 pt-6">
                    @if (session('status'))
                        <p class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-300">{{ session('status') }}</p>
                    @endif
                    @if (session('error'))
                        <p class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">{{ session('error') }}</p>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="border-t border-zinc-200 py-6 text-center text-sm text-zinc-500 dark:border-zinc-800">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </footer>
    </div>
</body>
</html>
