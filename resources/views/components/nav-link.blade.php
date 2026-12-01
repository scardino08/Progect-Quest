@props(['route', 'active' => null])

@php($isActive = request()->routeIs($active ?? $route))

<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class([
    'rounded-sm px-2 py-1 font-bold transition',
    'marker text-[#1a2233] dark:bg-none dark:text-marker dark:underline dark:decoration-2 dark:underline-offset-8' => $isActive,
    'text-ink/65 hover:text-ink hover:underline hover:decoration-2 hover:underline-offset-8 dark:text-white/65 dark:hover:text-white' => ! $isActive,
])>{{ $slot }}</a>
