@extends('admin.layout')
@section('title', 'Kategori Transaksi')
@section('section', 'Keuangan')
@section('content')
    <div class="page-header"><div><h1>Kategori Transaksi</h1><p class="muted">Kelompok pemasukan dan pengeluaran.</p></div>
        @can('menu-access', ['finance_categories', 'create'])<button class="btn btn-primary" type="button" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.categories.create') }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Kategori</button>@endcan
    </div>
    <div id="finance-content" data-refresh-url="{{ route('finance.categories.index') }}">@include('admin.finance.category-list')</div>
    @include('admin.finance.dialog')
    @include('admin.finance.assets', ['usesDataTable' => true])
@endsection
