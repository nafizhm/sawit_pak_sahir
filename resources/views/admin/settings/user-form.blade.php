@extends('admin.layout')
@section('title', $account->exists ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('section', 'Pengaturan')
@section('content')
    <div class="page-header"><div><a class="back-link" href="{{ route('settings.users.index') }}">Pengaturan Pengguna</a><h1>{{ $account->exists ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1></div></div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel data-form" method="post" action="{{ $account->exists ? route('settings.users.update', $account) : route('settings.users.store') }}">
        @csrf
        @if($account->exists) @method('PATCH') @endif
        @include('admin.settings.user-fields')
        <div class="actions full"><button class="btn btn-primary" type="submit">Simpan Pengguna</button><a class="btn btn-secondary" href="{{ route('settings.users.index') }}">Batal</a></div>
    </form>
@endsection
@push('scripts')<script src="{{ asset('settings.js') }}"></script>@endpush
