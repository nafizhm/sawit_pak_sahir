@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">Ringkasan perkebunan, stok, dan penjualan.</p>
        </div>
    </div>

    <section class="stats" aria-label="Ringkasan perkebunan">
        @foreach ([
            ['Lahan aktif', $estates, 'lahan', 'â–±'],
            ['Bidang aktif', $plots, 'bidang', 'â–¦'],
            ['Pekerja aktif', $workers, 'pekerja', 'â™™'],
            ['Bidang tanpa pekerja', $unassigned, 'penugasan', 'â‰¡'],
        ] as [$label, $count, $menu, $icon])
            @can('menu-access', ['master_'.$menu, 'read'])
            <a class="stat-card" href="{{ route('master.index', $menu) }}">
                <span class="tile-icon" aria-hidden="true">{{ $icon }}</span>
                <span class="stat-name">{{ $label }}</span>
                <strong>{{ number_format($count, 0, ',', '.') }}</strong>
            </a>
            @endcan
        @endforeach
    </section>

    <section class="stats" aria-label="Ringkasan stok dan piutang">
        @if($stock !== null)
            <div class="stat-card">
                <span class="tile-icon" aria-hidden="true"><i class="fas fa-boxes"></i></span>
                <span class="stat-name">Stok belum dikirim</span>
                <strong>{{ number_format($stock, 2, ',', '.') }} kg</strong>
                <small class="muted">Total panen dikurangi barang yang sudah dikirim, termasuk stok belum terjual.</small>
            </div>
        @endif
        @if($receivables !== null)
            <div class="stat-card">
                <span class="tile-icon" aria-hidden="true"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="stat-name">Piutang penjualan (belum cair)</span>
                <strong>Rp{{ number_format($receivables, 0, ',', '.') }}</strong>
                <small class="muted">Sisa seluruh invoice setelah dikurangi pembayaran yang diterima.</small>
            </div>
        @endif
        @if($shippingExpense !== null)
            <div class="stat-card">
                <span class="tile-icon" aria-hidden="true"><i class="fas fa-truck"></i></span>
                <span class="stat-name">Biaya kirim bulan ini</span>
                <strong>Rp{{ number_format($shippingExpense, 0, ',', '.') }}</strong>
                <small class="muted">Pengeluaran pengiriman pada {{ $monthLabel }}. Tarif Rp250/kg.</small>
            </div>
        @endif
    </section>

    @can('menu-access', ['harvests', 'read'])
    @can('menu-access', ['harvest_sales', 'read'])
    <section class="panel">
        <h2>Rincian Bagi hasil</h2>
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover mb-0">
                <thead><tr><th>Tgl panen</th><th>Nama / Bidang</th><th class="text-right">Jumlah panen (kg)</th><th class="text-right">Hasil jual</th><th class="text-right">Biaya kirim</th><th class="text-right">Biaya pupuk</th><th class="text-right">Nilai bagi hasil (50%)</th><th>Status</th><th>Rincian</th></tr></thead>
                <tbody>
                    @forelse($workerShares as $row)
                        <tr>
                            <td>{{ $row['harvest_dates'] }}</td>
                            <td>
                                <button type="button" class="btn btn-link p-0 text-left" data-toggle="modal" data-target="#share-detail-{{ $row['worker_id'] }}" aria-label="Lihat rincian bagi hasil {{ $row['name'] }}">{{ $row['name'] }}</button>
                                <small class="d-block text-muted">{{ $row['plots'] }}</small>
                            </td>
                            <td class="text-right">{{ number_format($row['weight'], 2, ',', '.') }}</td>
                            <td class="text-right">Rp{{ number_format($row['sales'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp{{ number_format($row['shipping'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp{{ number_format($row['fertilizer'], 0, ',', '.') }}</td>
                            <td class="text-right font-weight-bold">Rp{{ number_format($row['share'], 0, ',', '.') }}</td>
                            <td><span class="badge {{ $row['payout_status'] === 'Sudah cair' ? 'badge-success' : 'badge-warning' }}">{{ $row['payout_status'] }}</span></td>
                            <td><button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#share-detail-{{ $row['worker_id'] }}">Detail</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-3">Belum ada panen pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @foreach($workerShares as $row)
        @include('admin.worker-share-detail', ['row' => $row])
    @endforeach
    @endcan
    @endcan
@endsection
