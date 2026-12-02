@props(['route', 'active' => null])

@php($isActive = request()->routeIs($active ?? $route))

{{-- The link is tall enough to tap; the highlighter stroke stays on the text. --}}
<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class([
    'group inline-flex min-h-11 items-center px-2 font-bold transition',
    'text-black dark:text-marker' => $isActive,
    'text-ink/65 hover:text-ink dark:text-white/65 dark:hover:text-white' => ! $isActive,
])><span @class([
    'rounded-sm px-0.5',
    'marker dark:bg-none dark:underline dark:decoration-2 dark:underline-offset-8' => $isActive,
    'group-hover:underline group-hover:decoration-2 group-hover:underline-offset-8' => ! $isActive,
])>{{ $slot }}</span></a>
