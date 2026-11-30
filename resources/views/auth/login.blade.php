<x-layouts.app title="Accedi">
    <x-auth-card title="Accedi">
        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
            @csrf

            <x-form.input name="email" label="Email della scuola" type="email" required autofocus autocomplete="username" />
            <x-form.input name="password" label="Password" type="password" required autocomplete="current-password" />

            <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                <input type="checkbox" name="remember" class="size-4">
                Ricordami
            </label>

            <button type="submit" class="btn-primary">Accedi</button>
        </form>

        @if (config('services.google.enabled'))
            <div class="my-6 flex items-center gap-3 text-xs text-zinc-400">
                <span class="h-px grow bg-zinc-200 dark:bg-zinc-800"></span>
                oppure
                <span class="h-px grow bg-zinc-200 dark:bg-zinc-800"></span>
            </div>

            @error('google')
                <p class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                    {{ $message }}
                </p>
            @enderror

            <a href="{{ route('auth.google.redirect') }}" class="btn-secondary w-full">
                <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
                    <path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                    <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                    <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
                </svg>
                Accedi con Google
            </a>
        @endif

        <p class="mt-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
            Non hai un account?
            <a href="{{ route('register') }}" class="font-medium text-zinc-900 underline dark:text-zinc-100">Registrati</a>
        </p>
    </x-auth-card>
</x-layouts.app>
