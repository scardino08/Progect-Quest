@props(['title'])

<div class="mx-auto w-full max-w-md px-4 py-16">
    <div class="card animate-rise relative overflow-hidden p-8 pl-10">
        <div class="absolute inset-y-0 left-5 w-0.5 bg-margin/50 dark:hidden" aria-hidden="true"></div>
        <x-logo class="h-8 w-auto" />
        <h1 class="font-display mt-6 text-2xl font-bold tracking-tight">{{ $title }}</h1>
        <div class="mt-6">
            {{ $slot }}
        </div>
    </div>
</div>
