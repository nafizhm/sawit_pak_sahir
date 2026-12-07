@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">Ringkasan lahan dan penugasan hari ini.</p>
        </div>
    </div>

    <section class="stats" aria-label="Ringkasan perkebunan">
        @foreach ([
            ['Lahan aktif', $estates, 'lahan', '▱'],
            ['Bidang aktif', $plots, 'bidang', '▦'],
            ['Pekerja aktif', $workers, 'pekerja', '♙'],
            ['Bidang tanpa pekerja', $unassigned, 'penugasan', '≡'],
        ] as [$label, $count, $menu, $icon])
            <a class="stat-card" href="{{ route('master.index', $menu) }}">
                <span class="tile-icon" aria-hidden="true">{{ $icon }}</span>
                <span class="stat-name">{{ $label }}</span>
                <strong>{{ number_format($count, 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </section>

    <section class="panel quick-actions">
        <h2>Aksi cepat</h2>
        @if ($estates === 0 || $workers === 0)
            <p class="muted">Tambahkan lahan, bidang, dan pekerja untuk mulai mencatat penugasan.</p>
        @endif
        <div class="actions">
            <a class="button primary" href="{{ route('master.create', 'lahan') }}">Tambah Lahan</a>
            <a class="button secondary" href="{{ route('master.create', 'penugasan') }}">Buat Penugasan</a>
        </div>
    </section>
@endsection
