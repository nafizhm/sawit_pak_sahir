@extends('admin.layout')
@section('title', $title)
@section('section', 'Master Data')
@section('content')
    <div class="page-header">
        <h1>{{ $title }}</h1>
        @can('menu-access', ['master_'.$master, 'create'])
            <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('master.create', $master) }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ $master === 'penugasan' ? 'Buat Penugasan' : 'Tambah '.$title }}</button>
        @endcan
    </div>
    @if(in_array($master, ['bidang', 'penugasan'], true))
        <form method="get" action="{{ route('master.index', $master) }}" class="panel mb-3">
            <div class="form-row align-items-end">
                <div class="form-group col-md-4">
                    <label for="on_date">{{ $master === 'bidang' ? 'Penanggung jawab pada tanggal' : 'Penugasan berlaku pada tanggal' }}</label>
                    <input class="form-control" id="on_date" name="on_date" type="date" value="{{ $master === 'bidang' ? $assignmentDate : ($filters['on_date'] ?? '') }}">
                </div>
                <div class="form-group col-md-4">
                    <label for="worker_filter">Pekerja</label>
                    <select class="form-control" id="worker_filter" name="worker_id">
                        <option value="">Semua pekerja</option>
                        @foreach($workers as $worker)<option value="{{ $worker->id }}" @selected((string) ($filters['worker_id'] ?? '') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-4"><button class="btn btn-primary" type="submit">Terapkan</button> <a class="btn btn-outline-secondary" href="{{ route('master.index', $master) }}">Reset</a></div>
            </div>
        </form>
    @endif
    <div id="master-content" data-refresh-url="{{ route('master.index', ['master' => $master] + $filters) }}">@include('admin.master.table')</div>
    @include('admin.master.dialog')
    @include('admin.master.assets', ['usesDataTable' => true])
@endsection

@push('scripts')<script src="{{ asset('operating-expenses.js') }}"></script>@endpush
