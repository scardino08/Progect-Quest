@props(['route', 'active' => null])

<a href="{{ route($route) }}" @class([
    'hover:text-zinc-900 dark:hover:text-zinc-100',
    'font-medium text-zinc-900 dark:text-zinc-100' => request()->routeIs($active ?? $route),
])>{{ $slot }}</a>
