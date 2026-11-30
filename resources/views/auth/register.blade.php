<x-layouts.app title="Registrati">
    <x-auth-card title="Crea un account">
        <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
            @csrf

            <x-form.input name="name" label="Nome e cognome" required autofocus autocomplete="name" />
            <x-form.input name="email" label="Email della scuola" type="email" required autocomplete="username" placeholder="nome.cognome@{{ config('auth.allowed_email_domain') }}" />
            <x-form.input name="password" label="Password" type="password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Conferma password" type="password" required autocomplete="new-password" />

            <button type="submit" class="btn-primary">Registrati</button>
        </form>

        <p class="mt-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
            Hai già un account?
            <a href="{{ route('login') }}" class="font-medium text-zinc-900 underline dark:text-zinc-100">Accedi</a>
        </p>
    </x-auth-card>
</x-layouts.app>
