@extends('admin.layout')
@section('title', 'Buku Kasbon / Cicilan Pekerja')
@section('section', 'Operasional Kebun')
@section('hide-global-success', true)
@section('content')
<div class="page-header"><h1>Buku Kasbon / Cicilan Pekerja</h1></div>
@if(session('success'))<div class="alert alert-success text-center" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="panel mb-3"><p class="mb-0">Sisa utang sesuai filter: <strong>Rp{{ number_format($balance, 0, ',', '.') }}</strong></p></section>
<form method="get" action="{{ route('worker-debts.index') }}" class="panel mb-3"><div class="form-row align-items-end">
<div class="form-group col-md-5"><label for="debt-worker-filter">Pekerja</label><select class="form-control" id="debt-worker-filter" name="worker_id"><option value="">Semua pekerja</option>@foreach($workers as $worker)<option value="{{ $worker->id }}" @selected((string) ($filters['worker_id'] ?? '') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
<div class="form-group col-md-4"><label for="debt-kind-filter">Jenis</label><select class="form-control" id="debt-kind-filter" name="kind"><option value="">Semua jenis</option><option value="fertilizer" @selected(($filters['kind'] ?? '') === 'fertilizer')>Pupuk / Pestisida 4 Bulan</option><option value="cash_advance" @selected(($filters['kind'] ?? '') === 'cash_advance')>Kasbon</option></select></div><div class="form-group col-md-3"><button class="btn btn-primary">Tampilkan</button></div>
</div></form>
@can('menu-access', ['worker_debts', 'create'])
<div class="mb-3"><button class="btn btn-success" type="button" data-toggle="modal" data-target="#worker-debt-create-modal">Input Pupuk 4 Bulan / Kasbon</button></div>
<div class="modal fade" id="worker-debt-create-modal" tabindex="-1" aria-labelledby="worker-debt-create-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
<form method="post" action="{{ route('worker-debts.store') }}" enctype="multipart/form-data">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="modal-header"><h2 class="modal-title h5" id="worker-debt-create-title">Input Pupuk 4 Bulan / Kasbon</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
<div class="modal-body"><div class="form-row">
<div class="form-group col-md-6"><label for="debt-worker">Pekerja</label><select class="form-control" id="debt-worker" name="worker_id" required><option value="">Pilih pekerja</option>@foreach($workers->where('active', true) as $worker)<option value="{{ $worker->id }}" @selected((string) old('worker_id', $filters['worker_id'] ?? '') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
<div class="form-group col-md-6"><label for="debt-kind">Jenis tagihan</label><select class="form-control" id="debt-kind" name="kind" required><option value="fertilizer" @selected(old('kind') === 'fertilizer')>Pupuk / Pestisida (50% dicicil 4 bulan)</option><option value="cash_advance" @selected(old('kind') === 'cash_advance')>Kasbon (seluruh nominal pinjaman)</option></select></div>
<div class="form-group col-md-6"><label for="debt-issued">Tanggal Input</label><input class="form-control" id="debt-issued" name="issued_on" type="date" value="{{ old('issued_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-6"><label for="debt-total">Total Biaya Pupuk / Nominal Kasbon (Rp)</label><input class="form-control" id="debt-total" name="total_cost" type="number" min="1" step="1" max="999999999999" value="{{ old('total_cost') }}" required></div>
<div class="col-12"><p class="text-muted">Masukkan total seluruh belanja pada nota, termasuk jika terdiri dari beberapa jenis pupuk dan pestisida. Untuk pupuk/pestisida: 100% dicatat otomatis sebagai pengeluaran di Buku Kas dan Biaya Operasional; 50% menjadi utang pekerja yang dicicil 4 bulan, dan 50% ditanggung pemilik.</p></div>
<div class="form-group col-12"><label for="debt-description">Keterangan / Nama Siklus</label><textarea class="form-control" id="debt-description" name="description" rows="3" maxlength="500" placeholder="Contoh: NPK, urea, dan pestisida sesuai nota pembelian" required>{{ old('description') }}</textarea></div>
<div class="form-group col-12"><label for="debt-attachment">Lampiran foto nota (opsional)</label><input class="form-control-file" id="debt-attachment" name="attachment" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><small class="text-muted">Satu foto nota dapat memuat beberapa jenis barang. JPG, PNG, WebP, atau PDF; maksimal 5 MB.</small></div>
</div><p class="text-muted small">Cicilan mulai bulan input. Setiap siklus terpisah. Saldo belum dibayar tidak dihapus saat tenor selesai. Potongan otomatis diproses saat slip final transaksi terpadu diterbitkan.</p></div>
<div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Tagihan</button></div></form>
</div></div></div>
@if($errors->any())<script>$(function () { $('#worker-debt-create-modal').modal('show'); });</script>@endif
@endcan
@forelse($debts as $debt)
<section class="panel mb-3" id="debt-{{ $debt->id }}">
<div class="d-flex justify-content-between align-items-start"><div>
<h2 class="h5">#{{ $debt->id }} {{ $debt->worker_name }} / {{ $debt->kind === 'fertilizer' ? 'Pupuk & Pestisida' : 'Kasbon' }}</h2>
<p>{{ $debt->issued_on->format('d/m/Y') }} / {{ $debt->description }}</p></div>
@can('menu-access', ['worker_debts', 'update'])
@if(!$debt->cancelled_at && $debt->balance() > 0)<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#worker-debt-payment-{{ $debt->id }}">Catat Pembayaran Manual</button>@endif
@endcan
</div>
@if($debt->attachment_path)<p><a class="btn btn-sm btn-outline-secondary" href="{{ route('worker-debts.attachment', $debt->id) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip mr-1" aria-hidden="true"></i>Lihat Nota Pembelian</a></p>@endif
<p>Total biaya: Rp{{ number_format($debt->total_cost, 0, ',', '.') }} | {{ $debt->kind === 'fertilizer' ? 'Porsi pekerja (50%)' : 'Pokok kasbon' }}: Rp{{ number_format($debt->principal, 0, ',', '.') }} | Sisa: <strong>Rp{{ number_format($debt->balance(), 0, ',', '.') }}</strong> <span class="badge badge-secondary">{{ $debt->status() }}</span></p>
@if($debt->kind === 'fertilizer')
@if($debt->financialTransaction)<p class="text-muted small">Pengeluaran otomatis di Buku Kas dan Biaya Operasional: Rp{{ number_format($debt->financialTransaction->amount, 0, ',', '.') }} (100% total nota).</p>@endif
<p>Bulan berjalan: {{ $debt->tenorProgress() }}/4 | Porsi biaya pemilik: Rp{{ number_format($debt->total_cost - $debt->principal, 0, ',', '.') }}</p>
@php($installmentBalances = $debt->installmentBalances())
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Tenor</th><th>Bulan</th><th>Tagihan Terjadwal</th><th>Dibayar</th><th>Sisa Tagihan</th></tr></thead><tbody>@foreach($debt->installments as $installment)<tr><td>{{ $installment->sequence }}/4</td><td>{{ $installment->due_month->format('m/Y') }}</td><td>Rp{{ number_format($installment->amount, 0, ',', '.') }}</td><td>Rp{{ number_format($installmentBalances[$installment->id]['paid'], 0, ',', '.') }}</td><td>Rp{{ number_format($installmentBalances[$installment->id]['remaining'], 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
@endif
<h3 class="h6 mt-3">Riwayat Pembayaran ({{ $debt->payments->count() }})</h3>
<ul class="mt-2">@forelse($debt->payments as $payment)<li>{{ $payment->paid_on->format('d/m/Y') }} / Rp{{ number_format($payment->amount, 0, ',', '.') }} / {{ match ($payment->method) { 'cash' => 'Tunai', 'slip' => 'Potongan Slip', default => 'Transfer' } }} / {{ $payment->notes }} {{ $payment->cancelled_at ? '(Dibatalkan)' : '' }}
@if(!$payment->cancelled_at && !$payment->worker_share_slip_id)@can('menu-access', ['worker_debts', 'update'])<form class="d-inline" method="post" action="{{ route('worker-debts.cancel-payment', $payment->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan Pembayaran</button></form>@endcan @endif
</li>@empty<li>Belum ada pembayaran.</li>@endforelse</ul>
@can('menu-access', ['worker_debts', 'update'])
@if(!$debt->cancelled_at && $debt->balance() > 0)
<div class="modal fade" id="worker-debt-payment-{{ $debt->id }}" tabindex="-1" aria-labelledby="worker-debt-payment-title-{{ $debt->id }}" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><form method="post" action="{{ route('worker-debts.pay', $debt->id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="modal-header"><h2 class="modal-title h5" id="worker-debt-payment-title-{{ $debt->id }}">Catat Pembayaran Manual</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-row">
<div class="form-group col-md-3"><label for="paid-{{ $debt->id }}">Tanggal Bayar</label><input class="form-control" id="paid-{{ $debt->id }}" name="paid_on" type="date" min="{{ $debt->issued_on->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-3"><label for="amount-{{ $debt->id }}">Nominal (Rp)</label><input class="form-control" id="amount-{{ $debt->id }}" name="amount" type="number" min="1" max="{{ $debt->balance() }}" step="1" required></div>
<div class="form-group col-md-3"><label for="method-{{ $debt->id }}">Metode</label><select class="form-control" id="method-{{ $debt->id }}" name="method" required><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></div>
<div class="form-group col-md-3"><label for="notes-{{ $debt->id }}">Catatan</label><input class="form-control" id="notes-{{ $debt->id }}" name="notes" maxlength="500"></div>
</div><p class="text-muted small">Catatan ini memperbarui saldo utang. Buku kas tidak dicatat otomatis.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Pembayaran</button></div></form></div></div></div>
@endif
@if(!$debt->cancelled_at)<form class="mt-2" method="post" action="{{ route('worker-debts.cancel', $debt->id) }}">@csrf @if($debt->financialTransaction)<p class="text-muted small">Pembatalan tagihan ini juga membatalkan pengeluaran otomatisnya. Nota tetap tersimpan dalam riwayat.</p>@endif<button class="btn btn-sm btn-outline-danger">Batalkan Tagihan</button></form>@endif
@endcan
</section>
@empty<section class="panel">Belum ada tagihan sesuai filter.</section>@endforelse
@include('admin.pagination', ['paginator' => $debts])
@endsection
