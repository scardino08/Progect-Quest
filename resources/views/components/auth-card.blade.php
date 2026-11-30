@props(['title'])

<div class="mx-auto w-full max-w-sm px-4 py-16">
    <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        <div class="mt-6">
            {{ $slot }}
        </div>
    </div>
</div>
