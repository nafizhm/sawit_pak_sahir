@extends('admin.layout')
@section('title', 'Manajemen Panen')
@section('section', 'Manajemen Panen')
@section('content')
    <div class="page-header"><div><h1>Manajemen Panen</h1><p class="muted">Catat panen yang belum dijual atau periksa sisa panen. Untuk panen sekaligus penjualan, gunakan Transaksi Panen Terpadu.</p></div></div>
    @if(auth()->user()->user_type === 'pengawas' && !auth()->user()->supervisor_id)<div class="alert alert-info">Minta admin menghubungkan akun Anda ke data Pengawas melalui Pengaturan Pengguna, lalu memberikan Hak Akses Manajemen Panen.</div>@endif
    <form class="panel harvest-month-filter" method="get" action="{{ route('harvests.index') }}">
        <div><label for="harvest-month">Bulan Panen</label><select id="harvest-month" name="month_number" required>@foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $label)<option value="{{ $index + 1 }}" @selected((int) substr($month, 5, 2) === $index + 1)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="harvest-year">Tahun</label><select id="harvest-year" name="year" required>@foreach(collect(range(now()->year + 1, now()->year - 10))->push((int) substr($month, 0, 4))->unique()->sortDesc() as $year)<option value="{{ $year }}" @selected((int) substr($month, 0, 4) === $year)>{{ $year }}</option>@endforeach</select></div>
        <button class="btn btn-primary" type="submit" title="Tampilkan panen" aria-label="Tampilkan panen"><i class="fas fa-search" aria-hidden="true"></i></button>
    </form>
    <div id="master-content" class="finance-transactions-content" data-refresh-url="{{ route('harvests.index', ['month' => $month]) }}">@include('admin.harvests.list')</div>
    @can('menu-access', ['harvests', 'create'])<button class="btn btn-primary finance-add-button" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('harvests.create') }}" title="Tambah Panen" aria-label="Tambah Panen"><i class="fas fa-plus" aria-hidden="true"></i></button>@endcan
    <div class="modal fade" id="master-modal" tabindex="-1" aria-labelledby="master-modal-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"></div></div></div>
    <div class="modal fade" id="harvest-attachment-modal" tabindex="-1" aria-labelledby="harvest-attachment-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 id="harvest-attachment-title" class="modal-title h5">Lampiran Panen</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body" data-harvest-preview></div>
    </div></div></div>
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
@push('scripts')<script src="{{ asset('harvests.js') }}"></script>@endpush
