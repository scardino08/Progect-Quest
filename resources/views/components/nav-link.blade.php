@props(['route', 'active' => null])

@php($isActive = request()->routeIs($active ?? $route))

<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class([
    'rounded-full px-3.5 py-2 font-medium transition',
    'bg-ink text-white dark:bg-white dark:text-ink' => $isActive,
    'text-ink/60 hover:bg-ink/5 hover:text-ink dark:text-white/60 dark:hover:bg-white/10 dark:hover:text-white' => ! $isActive,
])>{{ $slot }}</a>
