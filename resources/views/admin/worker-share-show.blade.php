@extends('admin.layout')
@section('title', $slip->number)
@section('section', 'Slip Bagi Hasil')
@push('styles')
    <link rel="stylesheet" href="{{ asset('worker-share-detail.css') }}?v=20261217-2">
@endpush
@section('content')
<div class="worker-share-detail">
<div class="page-header"><div><a class="back-link" href="{{ route('worker-shares.index') }}"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Laporan Bagi Hasil</a><h1>{{ $slip->number }}</h1><p class="muted">Rincian pembagian hasil dan pencairan pekerja.</p></div><div class="slip-actions"><a class="btn btn-outline-primary" href="{{ route('worker-shares.print', $slip->id) }}" target="_blank" rel="noopener"><i class="fas fa-print mr-1" aria-hidden="true"></i>Cetak Slip</a><a class="btn btn-primary" href="{{ route('worker-shares.pdf', $slip->id) }}"><i class="fas fa-file-download mr-1" aria-hidden="true"></i>Unduh PDF</a></div></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="panel mb-3 slip-report-panel">
<div class="slip-preview-toolbar"><p>Laporan ringkas untuk dibagikan ke pekerja.</p><button type="button" class="btn btn-outline-primary btn-sm" data-slip-capture aria-controls="slip-report" aria-expanded="false"><i class="fas fa-camera mr-1" aria-hidden="true"></i>Mode Screenshot</button></div>
<article class="slip-report" id="slip-report" aria-label="Laporan bagi hasil pekerja">
<header class="slip-report-header"><span>{{ config('app.name') }}</span><h2>Laporan Bagi Hasil</h2><p>Rincian hasil penjualan dan hak pekerja</p></header>
@include('admin.worker-share-summary', ['compact' => true])
</article>
<div class="slip-capture-controls"><p>Ambil screenshot laporan di atas untuk dibagikan ke pekerja.</p><button type="button" class="btn btn-outline-secondary btn-sm" data-slip-capture-close>Kembali ke detail slip</button></div>
<div class="slip-related-actions">
@can('menu-access', ['whatsapp_sharing', 'read'])<a class="btn btn-outline-success" href="{{ route('whatsapp.slip', $slip->id) }}"><i class="fab fa-whatsapp mr-1" aria-hidden="true"></i>Bagikan lewat WhatsApp</a>@endcan
@if($slip->sale->attachment_path)<a class="btn btn-outline-secondary" href="{{ route('worker-shares.attachment', $slip->id) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip mr-1" aria-hidden="true"></i>Lihat Nota Penjualan</a>@endif
@can('menu-access', ['harvest_sales', 'read'])<a class="btn btn-outline-secondary" href="{{ route('harvest-sales.show', $slip->harvest_sale_id) }}">Lihat / Input Pembayaran<i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>@endcan
</div>
</section>
<section class="panel mb-3"><div class="slip-section-heading"><div><h2 class="h5">Riwayat Pencairan Pekerja</h2><p class="text-muted small">Pembayaran yang sudah dicatat untuk slip ini.</p></div><span class="slip-count">{{ $slip->payments->count() }} pencairan</span></div><div class="table-responsive"><table class="table slip-payments-table"><thead><tr><th scope="col">Tanggal</th><th scope="col" class="text-right">Nominal</th><th scope="col">Metode / Referensi</th><th scope="col">Status / Koreksi</th></tr></thead><tbody>@forelse($slip->payments as $payment)<tr><td class="text-nowrap">{{ $payment->paid_on->format('d/m/Y') }}</td><td class="text-right text-nowrap font-weight-bold">Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td>{{ $payment->method === 'cash' ? 'Tunai' : 'Transfer' }}<small class="d-block text-muted">{{ $payment->reference ?: 'Tanpa referensi' }}</small></td><td><span class="slip-payment-status {{ $payment->cancelled_at ? 'is-cancelled' : 'is-active' }}">{{ $payment->cancelled_at ? 'Dibatalkan' : 'Aktif' }}</span>@if($payment->cancelled_at)<small class="d-block mt-1 text-muted">{{ $payment->cancellation_reason }}</small>@endif
@if(!$payment->cancelled_at)@can('menu-access', ['worker_shares', 'update'])<details><summary>Batalkan Pencairan</summary><form method="post" action="{{ route('worker-shares.cancel-payment', $payment->id) }}">@csrf<label for="cancel-payment-{{ $payment->id }}">Alasan</label><input class="form-control mb-2" id="cancel-payment-{{ $payment->id }}" name="reason" maxlength="500" required><button class="btn btn-sm btn-outline-danger">Batalkan</button></form></details>@endcan @endif
</td></tr>@empty<tr><td colspan="4" class="slip-empty-state"><i class="fas fa-wallet" aria-hidden="true"></i><strong>Belum ada pencairan.</strong><span>{{ $slip->net_payable === 0 ? 'Seluruh hak pekerja telah dialokasikan melalui potongan atau tidak ada nilai bersih yang perlu dicairkan.' : 'Pencairan yang dicatat akan ditampilkan di sini.' }}</span></td></tr>@endforelse</tbody></table></div></section>
@can('menu-access', ['worker_shares', 'update'])
@if(!$slip->cancelled_at && $slip->balance() > 0)
<section class="panel mb-3"><div class="slip-section-heading"><div><h2 class="h5">Catat Pencairan</h2><p class="text-muted small">Simpan setelah pekerja menerima uang. Pengeluaran otomatis dicatat di buku kas dan tidak masuk biaya operasional.</p></div></div><form method="post" action="{{ route('worker-shares.pay', $slip->id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="form-row">
<div class="form-group col-md-3"><label for="share-paid-on">Tanggal Bayar</label><input class="form-control" id="share-paid-on" name="paid_on" type="date" min="{{ $slip->sale_date->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required></div>
<div class="form-group col-md-3"><label for="share-amount">Nominal (Rp)</label><input class="form-control" id="share-amount" name="amount" type="text" inputmode="numeric" data-rupiah-input maxlength="15" pattern="[0-9]+(\.[0-9]{3})*" value="{{ number_format((int) old('amount', $slip->balance()), 0, ',', '.') }}" placeholder="Contoh: 825.000" autocomplete="off" required></div>
<div class="form-group col-md-3"><label for="share-method">Metode</label><select class="form-control" id="share-method" name="method"><option value="cash" @selected(old('method', 'cash') === 'cash')>Tunai</option><option value="transfer" @selected(old('method') === 'transfer')>Transfer</option></select></div>
<div class="form-group col-md-3"><label for="share-reference">Referensi (opsional)</label><input class="form-control" id="share-reference" name="reference" maxlength="255" value="{{ old('reference') }}"></div>
</div><button class="btn btn-primary">Simpan Pencairan</button></form></section>
@endif
@if(!$slip->cancelled_at)<details class="panel slip-correction mb-3"><summary>Batalkan Slip untuk Koreksi</summary><p>Batalkan seluruh pencairan aktif terlebih dahulu. Koreksi pekerja dilakukan dari slip paling akhir.</p><form method="post" action="{{ route('worker-shares.cancel', $slip->id) }}">@csrf<label for="cancel-slip-reason">Alasan Pembatalan</label><input class="form-control mb-2" id="cancel-slip-reason" name="reason" maxlength="500" required><button class="btn btn-outline-danger">Batalkan Slip dan Pulihkan Potongan</button></form></details>@endif
@endcan
@if($slip->cancelled_at)
@can('menu-access', ['worker_shares', 'create'])
<section class="panel"><h2 class="h5">Terbitkan Slip Revisi</h2><p>Jika nominal penjualan atau angkut perlu diubah, koreksi penjualan terlebih dahulu. Slip sebelumnya tetap tersimpan.</p>
@can('menu-access', ['harvest_sales', 'read'])<p><a href="{{ route('harvest-sales.index') }}">Buka daftar penjualan untuk koreksi</a></p>@endcan
<form method="post" action="{{ route('worker-shares.issue', $slip->harvest_sale_id) }}" data-reissue-form data-preview-url="{{ route('worker-shares.preview', $slip->harvest_sale_id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="preview_token"><div class="mb-2" data-reissue-output aria-live="polite"></div><button type="button" class="btn btn-outline-primary" data-reissue-preview>Tampilkan Simulasi Revisi</button> <button class="btn btn-primary" data-reissue-save disabled>Terbitkan Revisi</button></form>
</section>
@endcan
@endif
</div>
@endsection
@push('scripts')<script src="{{ asset('operating-expenses.js') }}?v={{ filemtime(public_path('operating-expenses.js')) }}"></script><script src="{{ asset('worker-shares.js') }}?v=20261217-3"></script>@endpush
