@extends('admin.layout')
@section('title', 'Rekap Semua Penjualan')
@section('section', 'Rekap Semua Penjualan')
@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Rekap Semua Penjualan</h1>
            <p class="muted">Kelola penjualan, pembayaran pembeli, invoice, dan pengiriman. Transaksi diurutkan menurut waktu input terbaru.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
            @can('menu-access', ['integrated_harvests', 'create'])
                <a class="btn btn-primary" href="{{ route('integrated-harvests.create') }}">+ Inputan Baru</a>
            @endcan
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="sales-page-actions" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Lainnya</button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="sales-page-actions">
                    @can('menu-access', ['plantation_analytics', 'read'])
                        <a class="dropdown-item" href="{{ route('plantation-analytics.index') }}">Dasbor Analisa Kebun</a>
                        <div class="dropdown-divider"></div>
                    @endcan
                    <a class="dropdown-item" href="{{ route('sales-recap.export', ['format' => 'xlsx'] + request()->query()) }}">Ekspor Excel</a>
                    <a class="dropdown-item" href="{{ route('sales-recap.export', ['format' => 'pdf'] + request()->query()) }}">Ekspor PDF</a>
                </div>
            </div>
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

    <section class="sales-recap-totals" aria-label="Total penjualan sesuai filter">
        <div><span>Berat terjual</span><strong>{{ number_format($totals['quantity'], 2, ',', '.') }} kg</strong></div>
        <div><span>Penjualan kotor</span><strong>Rp{{ number_format($totals['gross'], 0, ',', '.') }}</strong></div>
        <div><span>Angkut bertarif</span><strong>Rp{{ number_format($totals['shipping'], 0, ',', '.') }}</strong></div>
    </section>

    <section class="panel">
        <div class="table-responsive">
            <table class="table table-striped table-hover sales-recap-table mb-0">
                <thead><tr><th scope="col">Transaksi</th><th scope="col">Pekerja / Bidang</th><th scope="col" class="sales-recap-buyer">Pembeli</th><th scope="col" class="text-right">Penjualan</th><th scope="col" class="text-right">Angkut</th><th scope="col">Pembayaran</th><th scope="col">Pengiriman</th><th scope="col" class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse($sales as $sale)
                        @php($shippingAmount = \App\Models\HarvestSale::calculateTotal((string) $sale->quantity_kg, $sale->shippingRate()))
                        <tr>
                            <td class="text-nowrap"><strong class="d-block">{{ $sale->sale_date->format('d/m/Y') }}</strong><a class="small d-block" href="{{ $sale->activeSlip && auth()->user()->can('menu-access', ['worker_shares', 'read']) ? route('worker-shares.show', $sale->activeSlip).'#screenshot' : route('harvest-sales.show', $sale) }}">{{ $sale->invoice_number }}</a><small class="d-block text-muted">Input {{ $sale->created_at->format('d/m/Y H:i') }}</small></td>
                            <td class="sales-recap-worker"><strong class="d-block">{{ $sale->harvest->worker->name }}</strong><small class="d-block text-muted">{{ $sale->harvest->plot->name }}</small></td>
                            <td class="sales-recap-buyer">@if($sale->attachment_path)<button class="btn btn-link p-0 text-left" type="button" data-toggle="modal" data-target="#sale-attachment-modal" data-url="{{ route('harvest-sales.attachment', $sale) }}" data-mime="{{ $sale->attachment_mime }}" aria-label="Lihat lampiran {{ $sale->invoice_number }}">{{ $sale->buyer_name }}</button>@else{{ $sale->buyer_name }}@endif</td>
                            <td class="text-right text-nowrap"><strong class="d-block">Rp{{ number_format($sale->total_amount, 0, ',', '.') }}</strong><small class="d-block text-muted">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }} kg &times; Rp{{ number_format($sale->unit_price, 0, ',', '.') }}/kg</small></td>
                            <td class="text-right text-nowrap"><strong class="d-block">Rp{{ number_format($shippingAmount, 0, ',', '.') }}</strong><small class="d-block text-muted">Rp{{ number_format($sale->shippingRate(), 0, ',', '.') }}/kg</small></td>
                            <td><span class="badge {{ $sale->balance() === 0 ? 'badge-success' : ($sale->paidAmount() > 0 ? 'badge-warning' : 'badge-secondary') }}">{{ $sale->paymentStatus() }}</span><small class="d-block text-nowrap">Dibayar Rp{{ number_format($sale->paidAmount(), 0, ',', '.') }}</small><small class="d-block text-nowrap">Sisa Rp{{ number_format($sale->balance(), 0, ',', '.') }}</small></td>
                            <td><span class="badge {{ $sale->shipped_at ? 'badge-success' : 'badge-secondary' }}">{{ $sale->shipped_at ? 'Sudah dikirim' : 'Belum dikirim' }}</span><small class="d-block">{{ $sale->shippingExpense ? 'Pengeluaran dicatat' : 'Pengeluaran belum dicatat' }}</small></td>
                            <td class="text-right">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" id="sale-actions-{{ $sale->id }}" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="Aksi penjualan {{ $sale->invoice_number }}">Aksi</button>
                                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="sale-actions-{{ $sale->id }}">
                                        <a class="dropdown-item" href="{{ route('harvest-sales.show', $sale) }}">Pembayaran &amp; Riwayat</a>
                                        @if($sale->activeSlip)
                                            @can('menu-access', ['worker_shares', 'read'])
                                                <a class="dropdown-item" href="{{ route('worker-shares.show', $sale->activeSlip) }}"><i class="fas fa-eye mr-2" aria-hidden="true"></i>Detail slip · Lihat laporan bagi hasil</a>
                                                <a class="dropdown-item" href="{{ route('worker-shares.pdf', $sale->activeSlip) }}"><i class="fas fa-file-pdf mr-2" aria-hidden="true"></i>Unduh PDF bagi hasil</a>
                                            @endcan
                                        @endif
                                        @if(!$sale->activeSlip)
                                            <span class="dropdown-item-text small text-muted">Slip individual tidak tersedia</span>
                                        @endif
                                        <a class="dropdown-item" href="{{ route('harvest-sales.invoice', $sale) }}" target="_blank" rel="noopener">Cetak Invoice</a>
                                        @can('menu-access', ['harvest_sales', 'update'])
                                            <button class="dropdown-item" type="button" data-sale-shipping="{{ route('harvest-sales.shipping', $sale) }}" data-shipped="{{ $sale->shipped_at ? '1' : '0' }}" data-invoice="{{ $sale->invoice_number }}">{{ $sale->shipped_at ? 'Batalkan Pengiriman' : 'Konfirmasi Pengiriman' }}</button>
                                            <button class="dropdown-item" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('harvest-sales.edit', $sale) }}">Edit Penjualan</button>
                                        @endcan
                                        @if($sale->transporter_phone && auth()->user()->can('menu-access', ['whatsapp_sharing', 'read']))
                                            <a class="dropdown-item" href="{{ route('whatsapp.transporter', $sale) }}">Cek WA sopir</a>
                                        @endif
                                        @can('menu-access', ['harvest_sales', 'delete'])
                                            <div class="dropdown-divider"></div>
                                            <button class="dropdown-item text-danger" type="button" data-master-delete="{{ route('harvest-sales.destroy', $sale) }}" data-name="{{ $sale->invoice_number }}">Hapus Penjualan</button>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada penjualan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination', ['paginator' => $sales])
    </section>
    <div class="modal fade" id="sale-attachment-modal" tabindex="-1" aria-labelledby="sale-attachment-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5" id="sale-attachment-title">Lampiran Penjualan</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body" data-sale-attachment-preview></div>
    </div></div></div>
    @include('admin.harvest-sales.dialog')
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
@push('scripts')<script src="{{ asset('operating-expenses.js') }}?v={{ filemtime(public_path('operating-expenses.js')) }}"></script><script src="{{ asset('harvest-sales.js') }}?v={{ filemtime(public_path('harvest-sales.js')) }}"></script>@endpush
