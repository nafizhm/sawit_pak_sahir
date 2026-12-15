@extends('admin.layout')
@section('title', 'Rekap Semua Penjualan')
@section('section', 'Rekap Semua Penjualan')
@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Rekap Semua Penjualan</h1>
            <p class="muted">Transaksi legacy dan terpadu, diurutkan menurut waktu input terbaru. Tarif angkut ditampilkan terpisah dari pengeluaran yang sudah dicatat saat pengiriman.</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <a class="btn btn-outline-primary" href="{{ route('sales-recap.export', ['format' => 'xlsx'] + request()->query()) }}">Ekspor Excel</a>
            <a class="btn btn-outline-primary" href="{{ route('sales-recap.export', ['format' => 'pdf'] + request()->query()) }}">Ekspor PDF</a>
            @can('menu-access', ['integrated_harvests', 'create'])
                <a class="btn btn-primary" href="{{ route('integrated-harvests.create') }}">+ Inputan Baru</a>
            @endcan
        </div>
    </div>

    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <form class="panel mb-3" method="get" action="{{ route('sales-recap.index') }}">
        <div class="form-row align-items-end">
            <div class="form-group col-md-4"><label for="sales-search">Cari pekerja, tujuan jual, atau invoice</label><input class="form-control" id="sales-search" name="search" value="{{ $filters['search'] }}" maxlength="100" placeholder="Nama pekerja atau tujuan jual"></div>
            <div class="form-group col-md-2"><label for="sales-worker">Pekerja</label><select class="form-control" id="sales-worker" name="worker_id"><option value="">Semua pekerja</option>@foreach($workers as $worker)<option value="{{ $worker->id }}" @selected((string) $filters['worker_id'] === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label for="sales-from">Dari tanggal</label><input class="form-control" id="sales-from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="form-group col-md-2"><label for="sales-to">Sampai tanggal</label><input class="form-control" id="sales-to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            <div class="form-group col-md-2"><button class="btn btn-primary">Tampilkan</button> <a class="btn btn-outline-secondary" href="{{ route('sales-recap.index') }}">Reset</a></div>
        </div>
    </form>

    <section class="stats" aria-label="Total penjualan sesuai filter">
        <div class="stat-card"><span class="stat-name">Total berat terjual</span><strong>{{ number_format($totals['quantity'], 2, ',', '.') }} kg</strong><small class="muted">Seluruh hasil filter</small></div>
        <div class="stat-card"><span class="stat-name">Total penjualan kotor</span><strong>Rp{{ number_format($totals['gross'], 0, ',', '.') }}</strong><small class="muted">Berat × harga jual</small></div>
        <div class="stat-card"><span class="stat-name">Total biaya angkut bertarif</span><strong>Rp{{ number_format($totals['shipping'], 0, ',', '.') }}</strong><small class="muted">Biaya realisasi dicatat saat pengiriman dikonfirmasi</small></div>
    </section>

    <section class="panel">
        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover mb-0">
                <thead><tr><th>Waktu input terbaru</th><th>Nama pekerja / bidang</th><th>Tujuan jual</th><th class="text-right">Berat</th><th class="text-right">Harga/kg</th><th class="text-right">Penjualan</th><th class="text-right">Angkut</th><th>Status kirim / biaya</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($sales as $sale)
                        @php($shippingAmount = \App\Models\HarvestSale::calculateTotal((string) $sale->quantity_kg, $sale->shippingRate()))
                        <tr>
                            <td>{{ $sale->created_at->format('d/m/Y H:i') }}<small class="d-block text-muted">Jual {{ $sale->sale_date->format('d/m/Y') }}</small></td>
                            <td>{{ $sale->harvest->worker->name }}<small class="d-block text-muted">{{ $sale->harvest->plot->name }}</small></td>
                            <td>{{ $sale->buyer_name }}<small class="d-block text-muted">{{ $sale->invoice_number }}</small></td>
                            <td class="text-right">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }} kg</td>
                            <td class="text-right">Rp{{ number_format($sale->unit_price, 0, ',', '.') }}</td>
                            <td class="text-right">Rp{{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                            <td class="text-right">Rp{{ number_format($shippingAmount, 0, ',', '.') }}<small class="d-block text-muted">Rp{{ number_format($sale->shippingRate(), 0, ',', '.') }}/kg</small></td>
                            <td><span class="badge {{ $sale->shipped_at ? 'badge-success' : 'badge-secondary' }}">{{ $sale->shipped_at ? 'Sudah dikirim' : 'Belum dikirim' }}</span><small class="d-block">{{ $sale->shippingExpense ? 'Pengeluaran dicatat' : 'Pengeluaran belum dicatat' }}</small></td>
                            <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ $sale->activeSlip ? route('worker-shares.show', $sale->activeSlip) : route('harvest-sales.show', $sale) }}">{{ $sale->activeSlip ? 'Detail slip' : 'Detail penjualan' }}</a>@if(!$sale->activeSlip)<small class="d-block text-muted">Slip individual tidak tersedia</small>@endif @if($sale->transporter_phone && auth()->user()->can('menu-access', ['whatsapp_sharing', 'read']))<a class="btn btn-sm btn-outline-success mt-1" href="{{ route('whatsapp.transporter', $sale) }}">Cek WA sopir</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada penjualan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination', ['paginator' => $sales])
    </section>
@endsection
