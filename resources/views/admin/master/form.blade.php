@extends('admin.layout')
@section('title', ($item->exists ? 'Edit ' : 'Tambah ').$title)
@section('section', 'Master Data')

@section('content')
    <div class="page-header">
        <div>
            <a class="back-link" href="{{ route('master.index', $master) }}">{{ $title }}</a>
            <h1>{{ $item->exists ? 'Edit '.$title : ($master === 'penugasan' ? 'Buat Penugasan' : 'Tambah '.$title) }}</h1>
        </div>
    </div>

    @if ($master === 'penugasan' && !$item->exists && ($options['plot_id']->isEmpty() || $options['worker_id']->isEmpty()))
        <div class="flash notice">
            Siapkan <a href="{{ route('master.index', 'bidang') }}">bidang aktif</a> dan <a href="{{ route('master.index', 'pekerja') }}">pekerja aktif</a> sebelum membuat penugasan.
        </div>
    @elseif ($master === 'bidang' && $options['estate_id']->isEmpty())
        <div class="flash notice">Tambahkan <a href="{{ route('master.create', 'lahan') }}">lahan aktif</a> terlebih dahulu.</div>
    @endif

    <form class="panel data-form" method="post" action="{{ $item->exists ? route('master.update', [$master, $item->id]) : route('master.store', $master) }}">
        @csrf
        @if ($item->exists)
            @method('PATCH')
        @endif
        @include('admin.master.fields')
        <div class="actions full">
            <button class="button primary" type="submit">Simpan</button>
            <a class="button secondary" href="{{ $item->exists ? route('master.show', [$master, $item->id]) : route('master.index', $master) }}">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')<script src="{{ asset('operating-expenses.js') }}"></script>@endpush
