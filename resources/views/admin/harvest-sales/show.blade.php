@extends('admin.layout')
@section('title', $sale->invoice_number)
@section('section', 'Penjualan Hasil Panen')
@section('content')
    <div class="page-header"><div><a class="back-link" href="{{ route('harvest-sales.index') }}">Penjualan Hasil Panen</a><h1>{{ $sale->invoice_number }}</h1><p class="muted">{{ $sale->buyer_name }} &middot; {{ $sale->harvest->plot->name }}</p></div><a class="btn btn-outline-primary" href="{{ route('harvest-sales.invoice', $sale->id) }}" target="_blank" rel="noopener"><i class="fas fa-print mr-1" aria-hidden="true"></i>Cetak Invoice</a></div>
    <div id="master-content" data-refresh-url="{{ route('harvest-sales.show', $sale->id) }}">@include('admin.harvest-sales.payment-list')</div>
    @include('admin.harvest-sales.dialog')
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
@push('scripts')<script src="{{ asset('operating-expenses.js') }}"></script>@endpush
