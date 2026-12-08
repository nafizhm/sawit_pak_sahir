@extends('admin.layout')
@section('title', 'Biaya Operasional')
@section('section', 'Biaya Operasional')
@section('content')
    <div class="page-header"><div><h1>Biaya Operasional</h1><p class="muted">Pembelian pupuk dan kebutuhan operasional setiap bidang.</p></div><button class="btn btn-outline-primary finance-calendar-button" type="button" data-toggle="collapse" data-target="#operating-filters" aria-expanded="false" aria-controls="operating-filters" aria-label="Tampilkan atau sembunyikan filter" title="Filter"><i class="fas fa-filter" aria-hidden="true"></i></button></div>
    @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="collapse" id="operating-filters">
    <form class="panel operating-filter" method="get" action="{{ route('operating-expenses.index') }}">
        <div class="operating-filter-wide"><label for="filter-plot">Bidang</label><select id="filter-plot" name="plot_id"><option value="">Semua bidang</option>@foreach($plots as $plot)<option value="{{ $plot->id }}" @selected((string) ($filters['plot_id'] ?? '') === (string) $plot->id)>{{ $plot->estate->name }} / {{ $plot->name }}{{ $plot->active ? '' : ' (Nonaktif)' }}</option>@endforeach</select></div>
        <div><label for="date-from">Dari Tanggal</label><input type="date" id="date-from" name="date_from" value="{{ $filters['date_from'] }}" required></div>
        <div><label for="date-to">Sampai Tanggal</label><input type="date" id="date-to" name="date_to" value="{{ $filters['date_to'] }}" required></div>
        <div class="actions operating-filter-wide"><button class="btn btn-primary" type="submit">Tampilkan</button><a class="btn btn-outline-secondary" href="{{ route('operating-expenses.index') }}">Reset</a></div>
    </form>
    </div>
    <div id="master-content" class="finance-transactions-content" data-refresh-url="{{ route('operating-expenses.index', $filters) }}">@include('admin.operating-expenses.list')</div>
    @can('menu-access', ['operating_expenses', 'create'])<button class="btn btn-primary finance-add-button" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('operating-expenses.create') }}" title="Tambah Biaya" aria-label="Tambah Biaya"><i class="fas fa-plus" aria-hidden="true"></i></button>@endcan
    <div class="modal fade" id="master-modal" tabindex="-1" aria-labelledby="master-modal-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"></div></div></div>
    <div class="modal fade" id="harvest-attachment-modal" tabindex="-1" aria-labelledby="expense-attachment-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="expense-attachment-title">Lampiran Biaya Operasional</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body" data-harvest-preview></div></div></div></div>
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
@push('scripts')
    <script src="{{ asset('harvests.js') }}"></script>
    <script src="{{ asset('operating-expenses.js') }}"></script>
@endpush
