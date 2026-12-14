<x-layouts.app title="Pengguna" heading="Manajemen Pengguna" meta="Aktor: Admin">
    <x-glass-card>
        <form method="GET" class="form-actions">
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email" aria-label="Cari pengguna" />
            <button class="btn btn--glass btn--sm" type="submit">Cari</button>
        </form>
        <div class="glass-table-wrap">
            <table class="glass-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td>{{ $u->roles->pluck('name')->join(', ') }}</td>
                            <td class="tabular">{{ $u->created_at?->format('d/m/Y') }}</td>
                            <td class="num-right">
                                @unless ($u->hasRole('admin') || $u->isAnonymized())
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline-form" onsubmit="return confirm('Anonimkan akun ini sesuai UU PDP?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn--danger-soft btn--sm" type="submit">Anonimkan</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $users->links() }}</div>
    </x-glass-card>
</x-layouts.app>
