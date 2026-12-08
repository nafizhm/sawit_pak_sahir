@extends('admin.layout')
@section('title', 'Dashboard Pekerja')
@section('content')
    <div class="page-header"><div><h1>Selamat datang, {{ $worker->name }}</h1><p class="muted">Bidang dan riwayat penugasan Anda.</p></div></div>
    <section class="panel"><h2>Penugasan Saya</h2>
        <ul class="record-list">@forelse($assignments as $assignment)<li><div><strong>{{ $assignment->plot->estate->name }} / {{ $assignment->plot->name }}</strong><p class="muted">{{ $assignment->starts_on->format('d/m/Y') }} sampai {{ $assignment->ends_on?->format('d/m/Y') ?? 'sekarang' }}</p></div><span class="status">{{ $assignment->status() }}</span></li>@empty<li class="empty">Belum ada penugasan.</li>@endforelse</ul>
        @include('admin.pagination', ['paginator' => $assignments])
    </section>
@endsection
