@extends('admin.layout')
@section('title', 'Pengaturan Pengguna')
@section('section', 'Pengaturan')
@section('content')
    <div class="page-header">
        <div><h1>Pengaturan Pengguna</h1><p class="muted">Kelola akun login, jenis pengguna, dan status akun.</p></div>
        @can('menu-access', ['settings_users', 'create'])
            <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#user-modal" data-url="{{ route('settings.users.create') }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Pengguna</button>
        @endcan
    </div>
    <section class="panel">
        <div class="table-responsive">
            <table id="users-table" class="table table-striped table-hover w-100">
                <thead><tr><th>Nama</th><th>Username</th><th>Jenis</th><th>Pekerja / Pengawas</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach($users as $account)
                        @include('admin.settings.user-row')
                    @endforeach
                </tbody>
            </table>
        </div>

    </section>
<div class="modal fade" id="user-modal" tabindex="-1" aria-labelledby="user-modal-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"></div></div></div>
    @can('menu-access', ['settings_users', 'delete'])
        <div class="modal fade" id="delete-user-modal" tabindex="-1" aria-labelledby="delete-user-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><h2 class="modal-title h5" id="delete-user-title">Hapus Pengguna</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body"><p>Hapus akun <strong id="delete-user-name"></strong>? Data pekerja dan riwayat penugasan tetap tersimpan.</p></div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                    <form method="post" id="delete-user-form">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Ya, Hapus</button></form>
                </div>
            </div></div>
        </div>
    @endcan
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('templates/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('templates/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('templates/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('templates/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('templates/plugins/sweetalert2/sweetalert2.min.js') }}"></script>
    <script src="{{ asset('settings.js') }}"></script>
@endpush
