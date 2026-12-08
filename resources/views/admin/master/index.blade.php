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
    <div id="master-content" data-refresh-url="{{ route('master.index', $master) }}">@include('admin.master.table')</div>
    @include('admin.master.dialog')
    @include('admin.master.assets', ['usesDataTable' => true])
@endsection
