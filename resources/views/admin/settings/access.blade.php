@extends('admin.layout')
@section('title', 'Hak Akses')
@section('section', 'Pengaturan')
@section('content')
    <div class="page-header"><div><h1>Hak Akses</h1><p class="muted">Pilih pengguna, lalu tentukan izin setiap menu.</p></div></div>
    <section class="panel">
        <form class="search" method="get" action="{{ route('settings.access.index') }}">
            <label for="user_id">Pengguna</label><select id="user_id" name="user_id" required class="w-auto"><option value="">Pilih pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected($account?->id === $user->id)>{{ $user->name }} ({{ $user->username }}) — {{ $user->typeLabel() }}</option>@endforeach</select><button class="btn btn-primary" type="submit">Tampilkan</button>
        </form>
    </section>
    @if($account)
        @php($editable = !$account->is_super_admin && !$account->is(auth()->user()) && auth()->user()->can('menu-access', ['settings_access', 'update']))
        @if($account->is_super_admin)<div class="alert alert-info">Pemilik memiliki akses penuh dan tidak dapat dibatasi.</div>
        @elseif($account->is(auth()->user()))<div class="alert alert-info">Hak akses akun sendiri hanya dapat diubah oleh pengguna lain yang berwenang.</div>@endif
        @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form class="panel" method="post" action="{{ route('settings.access.update', $account) }}">
            @csrf @method('PUT')
            <h2 class="mb-3">{{ $account->name }} <small class="muted">{{ $account->typeLabel() }}</small></h2>
            <p class="muted mb-3">Izin Tambah, Ubah, dan Hapus memerlukan izin Lihat. Tanda — berarti tindakan belum tersedia pada menu tersebut.</p>
            <div class="table-responsive"><table class="table table-bordered table-hover">
                <thead><tr><th>Menu</th>@foreach($actions as $action => $label)<th class="text-center">{{ $label }} ({{ strtoupper(substr($action, 0, 1)) }})</th>@endforeach</tr></thead>
                <tbody>@foreach($menus as $key => $menu)
                    <tr><th scope="row">{{ $menu['label'] }}</th>
                        @foreach($actions as $action => $label)
                            <td class="text-center align-middle">
                                @if(in_array($action, $menu['actions'], true))
                                    <input class="access-checkbox" type="checkbox" name="permissions[{{ $key }}][{{ $action }}]" value="1" aria-label="{{ $label }} {{ $menu['label'] }}" @checked($account->is_super_admin || old('permissions.'.$key.'.'.$action, $errors->any() ? false : ($account->permissions[$key][$action] ?? false))) @disabled(!$editable)>
                                @else<span class="text-muted" aria-label="Tidak tersedia">—</span>@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach</tbody>
            </table></div>
            @if($editable)<button class="btn btn-primary" type="submit">Simpan Hak Akses</button>@endif
        </form>
    @endif
@endsection
