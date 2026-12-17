@extends('admin.layout')
@section('title', 'Invoice Jasa Angkut')
@section('section', 'Log Pengangkut')
@push('styles')
    <link rel="stylesheet" href="{{ asset('worker-share-detail.css') }}?v=20261217-4">
@endpush
@section('content')
<div class="worker-share-detail">
    <div class="page-header">
        <div><a class="back-link" href="{{ route('harvest-sales.shipping-log') }}"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Log Pengangkut</a><h1>Invoice Jasa Angkut</h1><p class="muted">Rincian biaya pengangkutan buah dari kebun ke pembeli.</p></div>
    </div>
    <section class="panel mb-3 slip-report-panel">
        <div class="slip-preview-toolbar"><p>Invoice ringkas untuk dibagikan ke pengangkut.</p><button type="button" class="btn btn-outline-primary btn-sm" data-slip-capture aria-controls="slip-report" aria-expanded="false"><i class="fas fa-camera mr-1" aria-hidden="true"></i>Mode Screenshot</button></div>
        <article class="slip-report" id="slip-report" aria-label="Invoice jasa angkut">
            <header class="slip-report-header"><span>{{ config('app.name') }}</span><h2>Invoice Jasa Angkut</h2><p>Pembayaran jasa pengangkutan buah sawit</p></header>
            <div class="slip-meta">
                <div><span>No. jasa angkut</span><strong>JA-{{ str_pad((string) $log->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                <div><span>Tanggal catatan</span><strong>{{ $log->recorded_at->format('d/m/Y') }}</strong></div>
                <div><span>Status pengiriman</span><strong class="status {{ $isCurrentShipment ? 'status-paid' : 'status-cancelled' }}">{{ $isCurrentShipment ? 'Dikonfirmasi' : ($log->action === 'cancelled' ? 'Dibatalkan' : 'Riwayat lama') }}</strong></div>
            </div>
            @if(!$isCurrentShipment)
                <div class="notice notice-danger">{{ $log->action === 'cancelled' ? 'Catatan pembatalan pengiriman.' : 'Pengiriman ini telah dibatalkan atau digantikan.' }} Invoice ini tidak berlaku sebagai tagihan aktif.</div>
            @endif
            <section class="people-grid">
                <div class="person-card"><span>Sumber buah</span><strong>{{ $log->sale->harvest->worker->name }}</strong><small>Bidang: {{ $log->sale->harvest->plot->name }}</small></div>
                <div class="person-card"><span>Pengangkut</span><strong>{{ $log->transporter_name ?: 'Belum diisi' }}</strong><small>WA: {{ $log->transporter_phone ?: 'Belum diisi' }}</small></div>
            </section>
            <section class="calculation-card">
                <h3>Rincian pengangkutan</h3>
                <table class="calculation-table"><tbody>
                    <tr><td>Invoice penjualan</td><td class="text-right">{{ $log->sale->invoice_number }}</td></tr>
                    <tr><td>Pabrik / pembeli</td><td class="text-right shipping-destination">{{ $log->sale->buyer_name }}</td></tr>
                    <tr><td>Tanggal penjualan</td><td class="text-right">{{ $log->sale->sale_date->format('d/m/Y') }}</td></tr>
                    <tr><td>Harga pembelian pabrik</td><td class="text-right">Rp{{ number_format($log->sale->unit_price, 0, ',', '.') }}/kg</td></tr>
                    <tr><td>Berat buah diangkut</td><td class="text-right">{{ number_format((float) $log->quantity_kg, 2, ',', '.') }} kg</td></tr>
                    <tr><td>Tarif jasa angkut</td><td class="text-right">Rp{{ number_format($log->shipping_rate, 0, ',', '.') }}/kg</td></tr>
                </tbody></table>
            </section>
            <section class="payout-grid">
                <div class="payout-card payout-worker"><span>Total jasa angkut</span><strong>Rp{{ number_format($log->amount, 0, ',', '.') }}</strong></div>
            </section>
            <p class="document-note">Nominal jasa angkut mengikuti catatan pengiriman. Invoice ini merupakan rincian biaya, bukan bukti pembayaran lunas.</p>
        </article>
        <div class="slip-capture-controls"><p>Ambil screenshot invoice di atas untuk dibagikan ke pengangkut.</p><button type="button" class="btn btn-outline-secondary btn-sm" data-slip-capture-close>Kembali ke invoice</button></div>
        <div class="slip-related-actions">
            @can('menu-access', ['whatsapp_sharing', 'read'])<a class="btn btn-outline-success" href="{{ route('whatsapp.shipment', $log->id) }}"><i class="fab fa-whatsapp mr-1" aria-hidden="true"></i>Konfirmasi via WA</a>@endcan
            <a class="btn btn-outline-secondary" href="{{ route('harvest-sales.shipping-log') }}">Kembali ke Log Pengangkut</a>
        </div>
    </section>
</div>
@endsection
@push('scripts')<script src="{{ asset('worker-shares.js') }}?v=20261217-3"></script>@endpush
