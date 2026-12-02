@props(['name', 'label', 'type' => 'text'])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name) }}" @endif
        {{ $attributes->class(['input', 'border-rose-400 dark:border-rose-400' => $errors->has($name)]) }}
    >
    @error($name)
        <p class="text-sm text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>
