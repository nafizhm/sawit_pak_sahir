@extends('admin.layout')
@section('title', 'Transaksi')
@section('section', 'Keuangan')
@section('content')
    <div class="page-header"><div><h1>Transaksi</h1><p class="muted">{{ \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('d F Y') }}</p></div>
        <button class="btn btn-outline-primary finance-calendar-button" type="button" data-toggle="modal" data-target="#finance-date-modal" aria-label="Filter tanggal transaksi" title="Filter tanggal"><i class="far fa-calendar-alt" aria-hidden="true"></i></button>
    </div>
    <div class="alert alert-info">Buku kas ini memuat transaksi kas yang dicatat di sini, pembayaran pembeli, dan biaya kirim terkonfirmasi. Pencairan slip, kasbon, dan pergerakan stok dicatat pada buku masing-masing dan belum seluruhnya terhubung ke saldo kas ini.</div>
    <div id="finance-content" class="finance-transactions-content" data-refresh-url="{{ route('finance.transactions.index', ['date' => $date]) }}">@include('admin.finance.transaction-list')</div>
    @can('menu-access', ['finance_transactions', 'create'])
        <button class="btn btn-primary finance-add-button" type="button" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.transactions.create', ['date' => $date]) }}" aria-label="Tambah Transaksi" title="Tambah Transaksi"><i class="fas fa-plus" aria-hidden="true"></i></button>
    @endcan
    <div class="modal fade" id="finance-date-modal" tabindex="-1" aria-labelledby="finance-date-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form method="get" action="{{ route('finance.transactions.index') }}">
                <div class="modal-header"><h2 class="modal-title h5" id="finance-date-title">Filter Tanggal</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body"><label for="finance-date">Tanggal Transaksi</label><input id="finance-date" type="date" name="date" value="{{ $date }}" required></div>
                <div class="modal-footer"><a class="btn btn-outline-secondary" href="{{ route('finance.transactions.index') }}">Hari Ini</a><button class="btn btn-primary" type="submit">Tampilkan</button></div>
            </form>
        </div></div>
    </div>
    @include('admin.finance.dialog')
    <div class="modal fade" id="attachment-modal" tabindex="-1" aria-labelledby="attachment-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5" id="attachment-modal-title">Lampiran Transaksi</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body" data-attachment-preview></div>
        </div></div>
    </div>
    @include('admin.finance.assets', ['usesDataTable' => false])
@endsection
