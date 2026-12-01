<x-layouts.admin title="Utenti">
    <p class="text-sm text-ink/50 dark:text-white/50">Gli utenti compaiono qui dopo il primo accesso con Google.</p>

    <div class="card mt-4 overflow-x-auto">
        <table class="w-full min-w-[560px] text-sm">
            <thead class="border-b border-ink/10 text-left text-ink/50 dark:text-white/50 dark:border-white/10">
                <tr>
                    <th class="p-3 font-medium">Nome</th>
                    <th class="p-3 font-medium">Prenotazioni in programma</th>
                    <th class="p-3 font-medium">Ruolo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink/5 dark:divide-white/5">
                @foreach ($users as $user)
                    <tr>
                        <td class="p-3">
                            {{ $user->name }}
                            <span class="block text-xs text-ink/50 dark:text-white/50">{{ $user->email }}</span>
                        </td>
                        <td class="p-3">{{ $user->bookings_count }}</td>
                        <td class="p-3">
                            @if ($user->is(auth()->user()))
                                <span class="text-ink/50 dark:text-white/50">Amministratore (tu)</span>
                            @elseif ($user->isConfiguredAdmin())
                                <span class="text-ink/50 dark:text-white/50">Amministratore (indicato nel file .env)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="is_admin" value="{{ $user->is_admin ? 0 : 1 }}">
                                    <span>{{ $user->is_admin ? 'Amministratore' : 'Utente' }}</span>
                                    <button type="submit" class="btn-secondary py-1">
                                        {{ $user->is_admin ? 'Togli amministratore' : 'Rendi amministratore' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
