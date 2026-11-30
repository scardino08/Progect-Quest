<x-layouts.admin title="Utenti">
    <p class="text-sm text-zinc-500">Gli utenti compaiono qui dopo il primo accesso con Google.</p>

    <div class="card mt-4 overflow-x-auto">
        <table class="w-full min-w-[560px] text-sm">
            <thead class="border-b border-zinc-200 text-left text-zinc-500 dark:border-zinc-800">
                <tr>
                    <th class="p-3 font-medium">Nome</th>
                    <th class="p-3 font-medium">Prenotazioni in programma</th>
                    <th class="p-3 font-medium">Ruolo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($users as $user)
                    <tr>
                        <td class="p-3">
                            {{ $user->name }}
                            <span class="block text-xs text-zinc-500">{{ $user->email }}</span>
                        </td>
                        <td class="p-3">{{ $user->bookings_count }}</td>
                        <td class="p-3">
                            @if ($user->is(auth()->user()))
                                <span class="text-zinc-500">Amministratore (tu)</span>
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
