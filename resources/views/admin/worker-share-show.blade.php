@extends('admin.layout')
@section('title', $slip->number)
@section('section', 'Slip Bagi Hasil')
@section('content')
<div class="page-header"><div><a href="{{ route('worker-shares.index') }}">Laporan Bagi Hasil</a><h1>{{ $slip->number }}</h1></div><div><a class="btn btn-outline-primary" href="{{ route('worker-shares.print', $slip->id) }}" target="_blank" rel="noopener">Cetak Slip</a> <a class="btn btn-primary" href="{{ route('worker-shares.pdf', $slip->id) }}">Unduh PDF</a></div></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="panel mb-3">@include('admin.worker-share-summary')
@can('menu-access', ['whatsapp_sharing', 'read'])<p class="mt-2"><a class="btn btn-outline-success" href="{{ route('whatsapp.slip', $slip->id) }}">Bagikan lewat WhatsApp</a></p>@endcan
@if($slip->sale->attachment_path)<p class="mt-2"><a href="{{ route('worker-shares.attachment', $slip->id) }}" target="_blank" rel="noopener">Lihat Nota Penjualan</a></p>@endif
@can('menu-access', ['harvest_sales', 'read'])<p class="mt-2"><a href="{{ route('harvest-sales.show', $slip->harvest_sale_id) }}">Lihat penjualan / konfirmasi pengiriman</a></p>@endcan
</section>
<section class="panel mb-3"><h2 class="h5">Riwayat Pencairan Pekerja</h2><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Tanggal</th><th>Nominal</th><th>Metode / Referensi</th><th>Status / Koreksi</th></tr></thead><tbody>@forelse($slip->payments as $payment)<tr><td>{{ $payment->paid_on->format('d/m/Y') }}</td><td>Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td>{{ $payment->method === 'cash' ? 'Tunai' : 'Transfer' }} / {{ $payment->reference }}</td><td>{{ $payment->cancelled_at ? 'Dibatalkan: '.$payment->cancellation_reason : 'Aktif' }}
@if(!$payment->cancelled_at)@can('menu-access', ['worker_shares', 'update'])<details><summary>Batalkan Pencairan</summary><form method="post" action="{{ route('worker-shares.cancel-payment', $payment->id) }}">@csrf<label for="cancel-payment-{{ $payment->id }}">Alasan</label><input class="form-control mb-2" id="cancel-payment-{{ $payment->id }}" name="reason" maxlength="500" required><button class="btn btn-sm btn-outline-danger">Batalkan</button></form></details>@endcan @endif
</td></tr>@empty<tr><td colspan="4">Belum ada pencairan.{{ $slip->net_payable === 0 ? ' Seluruh hak pekerja telah dialokasikan melalui potongan atau tidak ada nilai bersih yang perlu dicairkan.' : '' }}</td></tr>@endforelse</tbody></table></div></section>
@can('menu-access', ['worker_shares', 'update'])
@if(!$slip->cancelled_at && $slip->balance() > 0)
<section class="panel mb-3"><h2 class="h5">Catat Pencairan</h2><p class="text-muted small">Simpan setelah pekerja menerima uang. Pencatatan ini tidak otomatis membuat transaksi buku kas.</p><form method="post" action="{{ route('worker-shares.pay', $slip->id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="form-row">
<div class="form-group col-md-3"><label for="share-paid-on">Tanggal Bayar</label><input class="form-control" id="share-paid-on" name="paid_on" type="date" min="{{ $slip->sale_date->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required></div>
<div class="form-group col-md-3"><label for="share-amount">Nominal (Rp)</label><input class="form-control" id="share-amount" name="amount" type="number" min="1" max="{{ $slip->balance() }}" step="1" value="{{ old('amount', $slip->balance()) }}" required></div>
<div class="form-group col-md-3"><label for="share-method">Metode</label><select class="form-control" id="share-method" name="method"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></div>
<div class="form-group col-md-3"><label for="share-reference">Referensi (opsional)</label><input class="form-control" id="share-reference" name="reference" maxlength="255" value="{{ old('reference') }}"></div>
</div><button class="btn btn-primary">Simpan Pencairan</button></form></section>
@endif
@if(!$slip->cancelled_at)<details class="panel mb-3"><summary>Batalkan Slip untuk Koreksi</summary><p>Batalkan seluruh pencairan aktif terlebih dahulu. Koreksi pekerja dilakukan dari slip paling akhir.</p><form method="post" action="{{ route('worker-shares.cancel', $slip->id) }}">@csrf<label for="cancel-slip-reason">Alasan Pembatalan</label><input class="form-control mb-2" id="cancel-slip-reason" name="reason" maxlength="500" required><button class="btn btn-outline-danger">Batalkan Slip dan Pulihkan Potongan</button></form></details>@endif
@endcan
@if($slip->cancelled_at)
@can('menu-access', ['worker_shares', 'create'])
<section class="panel"><h2 class="h5">Terbitkan Slip Revisi</h2><p>Jika nominal penjualan atau angkut perlu diubah, koreksi penjualan terlebih dahulu. Slip sebelumnya tetap tersimpan.</p>
@can('menu-access', ['harvest_sales', 'read'])<p><a href="{{ route('harvest-sales.index') }}">Buka daftar penjualan untuk koreksi</a></p>@endcan
<form method="post" action="{{ route('worker-shares.issue', $slip->harvest_sale_id) }}" data-reissue-form data-preview-url="{{ route('worker-shares.preview', $slip->harvest_sale_id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="preview_token"><div class="mb-2" data-reissue-output aria-live="polite"></div><button type="button" class="btn btn-outline-primary" data-reissue-preview>Tampilkan Simulasi Revisi</button> <button class="btn btn-primary" data-reissue-save disabled>Terbitkan Revisi</button></form>
</section>
@endcan
@endif
@endsection
@push('scripts')<script src="{{ asset('worker-shares.js') }}"></script>@endpush
