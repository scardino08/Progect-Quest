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
        @php
            $menu = collect([
                ['route' => 'games.index', 'active' => 'games.index', 'label' => 'Giochi', 'show' => true],
                ['route' => 'bookings.index', 'active' => 'bookings.index', 'label' => 'Le mie prenotazioni', 'show' => auth()->check() && auth()->user()->can('book-headsets')],
                ['route' => 'admin.dashboard', 'active' => 'admin.*', 'label' => 'Amministrazione', 'show' => auth()->check() && auth()->user()->can('admin')],
            ])->where('show', true);
        @endphp
        <header class="sticky top-0 z-30 border-b-2 border-black bg-mist dark:border-marker dark:bg-night">
            <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
                <a href="{{ route('home') }}" class="group flex min-h-11 items-center gap-3">
                    <x-logo class="h-7 w-auto shrink-0" />
                    <span class="font-display text-lg font-extrabold tracking-tight [font-stretch:125%]">{{ config('app.name') }}</span>
                </a>

                {{-- Tablet and computer: everything in one row. --}}
                <nav class="hidden items-center gap-1 text-sm md:flex" aria-label="Menu principale">
                    @foreach ($menu as $item)
                        <x-nav-link :route="$item['route']" :active="$item['active']">{{ $item['label'] }}</x-nav-link>
                    @endforeach
                    @auth
                        <span class="ml-2 flex items-center gap-2 border-l border-ink/20 pl-3 dark:border-white/20">
                            <span class="leading-tight">
                                <span class="block font-medium">{{ auth()->user()->name }}</span>
                                <span class="block text-xs text-ink/55 dark:text-white/55">{{ auth()->user()->roleLabel() }}</span>
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-md px-3 py-2 text-ink/60 underline-offset-4 transition hover:text-ink hover:underline dark:text-white/60 dark:hover:text-white">Esci</button>
                            </form>
                        </span>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary ml-2 py-2">Accedi</a>
                    @endauth
                </nav>

                {{-- Phone: a menu that opens below the bar. --}}
                <details class="group md:hidden" data-mobile-menu>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-md border-2 border-black px-3 font-bold dark:border-marker [&::-webkit-details-marker]:hidden">
                        <svg class="size-5 group-open:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg class="hidden size-5 group-open:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        Menu
                    </summary>
                    <nav class="absolute inset-x-0 top-full border-b-2 border-black bg-mist px-4 pt-2 pb-4 shadow-[0_12px_20px_-12px_rgb(0_0_0/0.35)] dark:border-marker dark:bg-night" aria-label="Menu principale">
                        @auth
                            <p class="border-b border-ink/15 py-3 leading-tight dark:border-white/15">
                                <span class="block font-bold">{{ auth()->user()->name }}</span>
                                <span class="block text-sm text-ink/60 dark:text-white/60">{{ auth()->user()->roleLabel() }}</span>
                            </p>
                        @endauth
                        <ul class="grid">
                            @foreach ($menu as $item)
                                @php($isActive = request()->routeIs($item['active']))
                                <li>
                                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif @class([
                                        'flex min-h-12 items-center border-b border-ink/10 text-base font-bold dark:border-white/10',
                                        'text-ink dark:text-marker' => $isActive,
                                        'text-ink/75 dark:text-white/75' => ! $isActive,
                                    ])><span @class(['marker px-1 text-black dark:bg-none dark:text-marker' => $isActive])>{{ $item['label'] }}</span></a>
                                </li>
                            @endforeach
                        </ul>
                        @auth
                            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                                @csrf
                                <button type="submit" class="btn-secondary w-full py-3">Esci</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-primary mt-4 w-full py-3">Accedi</a>
                        @endauth
                    </nav>
                </details>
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
