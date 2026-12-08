<tr id="user-{{ $account->id }}">
    <td>{{ $account->name }}</td><td>{{ $account->username }}</td><td>{{ $account->typeLabel() }}</td>
    <td>{{ $account->worker?->name ?? $account->supervisor?->name ?? '-' }}</td>
    <td><span class="badge {{ $account->active ? 'badge-success' : 'badge-secondary' }}">{{ $account->active ? 'Aktif' : 'Nonaktif' }}</span></td>
    <td><div class="actions">
        @can('menu-access', ['settings_users', 'update'])
            @if(!$account->is_super_admin || auth()->user()->is_super_admin)
                <button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#user-modal" data-url="{{ route('settings.users.edit', $account) }}">Edit</button>
            @endif
        @endcan
        @can('menu-access', ['settings_access', 'read'])
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('settings.access.index', ['user_id' => $account->id]) }}">Hak Akses</a>
        @endcan
        @can('menu-access', ['settings_users', 'delete'])
            @if(!$account->is_super_admin && !$account->is(auth()->user()))
                <button class="btn btn-sm btn-outline-danger" type="button" data-toggle="modal" data-target="#delete-user-modal" data-action="{{ route('settings.users.destroy', $account) }}" data-name="{{ $account->name }}">Hapus</button>
            @endif
        @endcan
    </div></td>
</tr>
