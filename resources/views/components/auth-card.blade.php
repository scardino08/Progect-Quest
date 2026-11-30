@props(['title'])

<div class="mx-auto w-full max-w-md px-4 py-16">
    <div class="card animate-rise relative overflow-hidden p-8">
        <div class="bg-lens absolute inset-x-0 top-0 h-1" aria-hidden="true"></div>
        <x-logo class="h-8 w-auto" />
        <h1 class="font-display mt-6 text-2xl font-bold tracking-tight">{{ $title }}</h1>
        <div class="mt-6">
            {{ $slot }}
        </div>
    </div>
</div>
