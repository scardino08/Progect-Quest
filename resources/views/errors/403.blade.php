<x-layouts.app title="Accesso non consentito">
    <div class="mx-auto max-w-xl px-4 py-20">
        <div class="card p-8">
            <h1 class="font-display text-2xl font-bold tracking-tight">Questa pagina non è per te</h1>
            <p class="mt-3 text-ink/70 dark:text-white/70">
                {{ $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Non hai il permesso di aprire questa pagina.' }}
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                @can('admin')
                    <a href="{{ route('admin.breaks.index') }}" class="btn-primary">Prenota una pausa</a>
                    <a href="{{ route('admin.bookings') }}" class="btn-secondary">Vedi chi ha prenotato</a>
                @else
                    <a href="{{ route('home') }}" class="btn-primary">Torna alla home</a>
                @endcan
            </div>
        </div>
    </div>
</x-layouts.app>
