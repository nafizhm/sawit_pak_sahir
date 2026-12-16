@extends('admin.layout')
@section('title', 'Penjualan Hasil Panen')
@section('section', 'Penjualan Hasil Panen')
@section('content')
    <div class="page-header"><div><h1>Penjualan Hasil Panen</h1><p class="muted">Kelola invoice, pembayaran pembeli, dan konfirmasi pengiriman. Input baru melalui Transaksi Panen Terpadu.</p></div><button class="btn btn-outline-primary finance-calendar-button" type="button" data-toggle="collapse" data-target="#sales-filter" aria-expanded="false" aria-controls="sales-filter" aria-label="Filter bulan"><i class="fas fa-filter" aria-hidden="true"></i></button></div>
    <div class="collapse" id="sales-filter"><form class="panel harvest-filter" method="get" action="{{ route('harvest-sales.index') }}"><div><label for="sales-month">Bulan Penjualan</label><input id="sales-month" type="month" name="month" value="{{ $month }}" required></div><button class="btn btn-primary" type="submit">Tampilkan</button></form></div>
    <div id="master-content" class="finance-transactions-content" data-refresh-url="{{ route('harvest-sales.index', ['month' => $month]) }}">@include('admin.harvest-sales.list')</div>
    @can('menu-access', ['integrated_harvests', 'create'])<a class="btn btn-primary finance-add-button" href="{{ route('integrated-harvests.create') }}" aria-label="Transaksi Panen Terpadu" title="Transaksi Panen Terpadu"><i class="fas fa-plus" aria-hidden="true"></i></a>@endcan
    @include('admin.harvest-sales.dialog')
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
@push('scripts')<script src="{{ asset('operating-expenses.js') }}?v={{ filemtime(public_path('operating-expenses.js')) }}"></script><script src="{{ asset('harvest-sales.js') }}?v={{ filemtime(public_path('harvest-sales.js')) }}"></script>@endpush
