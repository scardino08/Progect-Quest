<x-layouts.app title="Registrati">
    <x-auth-card title="Crea un account">
        <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
            @csrf

            <x-form.input name="name" label="Nome e cognome" required autofocus autocomplete="name" />
            @php($schoolDomain = '@'.config('auth.allowed_email_domain'))
            <x-form.input name="email" label="Email della scuola" type="email" required autocomplete="username"
                          :placeholder="'nome.cognome'.$schoolDomain"
                          :pattern="'[^@\\s]+'.preg_quote($schoolDomain)"
                          :title="'Usa la tua email della scuola ('.$schoolDomain.')'"
                          aria-describedby="email-aiuto" />
            <p id="email-aiuto" class="-mt-2 text-sm text-ink/60 dark:text-white/60">Possono registrarsi solo gli indirizzi <strong>{{ $schoolDomain }}</strong>.</p>
            <x-form.input name="password" label="Password" type="password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Conferma password" type="password" required autocomplete="new-password" />

            <button type="submit" class="btn-primary mt-2 py-3 text-base">Registrati</button>
        </form>

        <p class="mt-6 text-center text-sm text-ink/60 dark:text-white/60">
            Hai già un account?
            <a href="{{ route('login') }}" class="font-semibold text-iris underline-offset-4 hover:underline">Accedi</a>
        </p>
    </x-auth-card>
</x-layouts.app>
