@extends('admin.layout')
@section('title', 'Buku Kasbon / Cicilan Pekerja')
@section('section', 'Operasional Kebun')
@section('content')
<div class="page-header"><h1>Buku Kasbon / Cicilan Pekerja</h1></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="panel mb-3"><p class="mb-0">Sisa utang sesuai filter: <strong>Rp{{ number_format($balance, 0, ',', '.') }}</strong></p></section>
<form method="get" action="{{ route('worker-debts.index') }}" class="panel mb-3"><div class="form-row align-items-end">
<div class="form-group col-md-5"><label for="debt-worker-filter">Pekerja</label><select class="form-control" id="debt-worker-filter" name="worker_id"><option value="">Semua pekerja</option>@foreach($workers as $worker)<option value="{{ $worker->id }}" @selected((string) ($filters['worker_id'] ?? '') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
<div class="form-group col-md-4"><label for="debt-kind-filter">Jenis</label><select class="form-control" id="debt-kind-filter" name="kind"><option value="">Semua jenis</option><option value="fertilizer" @selected(($filters['kind'] ?? '') === 'fertilizer')>Pupuk / Pestisida 4 Bulan</option><option value="cash_advance" @selected(($filters['kind'] ?? '') === 'cash_advance')>Kasbon</option></select></div><div class="form-group col-md-3"><button class="btn btn-primary">Tampilkan</button></div>
</div></form>
@can('menu-access', ['worker_debts', 'create'])
<details class="panel mb-3" @if($errors->any()) open @endif><summary>Input Pupuk 4 Bulan / Kasbon</summary>
<form method="post" action="{{ route('worker-debts.store') }}" class="mt-3">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="form-row">
<div class="form-group col-md-6"><label for="debt-worker">Pekerja</label><select class="form-control" id="debt-worker" name="worker_id" required><option value="">Pilih pekerja</option>@foreach($workers->where('active', true) as $worker)<option value="{{ $worker->id }}" @selected((string) old('worker_id', $filters['worker_id'] ?? '') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
<div class="form-group col-md-6"><label for="debt-kind">Jenis tagihan</label><select class="form-control" id="debt-kind" name="kind" required><option value="fertilizer" @selected(old('kind') === 'fertilizer')>Pupuk / Pestisida (50% dicicil 4 bulan)</option><option value="cash_advance" @selected(old('kind') === 'cash_advance')>Kasbon (seluruh nominal pinjaman)</option></select></div>
<div class="form-group col-md-6"><label for="debt-issued">Tanggal Input</label><input class="form-control" id="debt-issued" name="issued_on" type="date" value="{{ old('issued_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-6"><label for="debt-total">Total Biaya Pupuk / Nominal Kasbon (Rp)</label><input class="form-control" id="debt-total" name="total_cost" type="number" min="1" step="1" max="999999999999" value="{{ old('total_cost') }}" required></div>
<div class="form-group col-12"><label for="debt-movement">Referensi pemakaian pupuk (opsional, khusus tagihan pupuk)</label><select class="form-control" id="debt-movement" name="farm_input_movement_id"><option value="">Input biaya manual tanpa referensi stok</option>@foreach($movements as $movement)<option value="{{ $movement->id }}" @selected((string) old('farm_input_movement_id') === (string) $movement->id)>#{{ $movement->id }} {{ $movement->input_name }} / {{ $movement->worker?->name }} / {{ $movement->movement_on->format('d/m/Y') }} / Rp{{ number_format($movement->totalCost(), 0, ',', '.') }}</option>@endforeach</select><small class="text-muted">Jika dipilih, total biaya mengikuti nilai pemakaian stok yang tersimpan.</small></div>
<div class="form-group col-12"><label for="debt-description">Keterangan / Nama Siklus</label><input class="form-control" id="debt-description" name="description" maxlength="500" value="{{ old('description') }}" required></div>
</div><button class="btn btn-primary">Simpan Tagihan</button><p class="text-muted small mt-2">Cicilan mulai bulan input. Setiap siklus terpisah. Saldo belum dibayar tidak dihapus saat tenor selesai. Potongan otomatis diproses saat slip final transaksi terpadu diterbitkan.</p>
</form></details>
@endcan
@forelse($debts as $debt)
<section class="panel mb-3">
<h2 class="h5">#{{ $debt->id }} {{ $debt->worker_name }} / {{ $debt->kind === 'fertilizer' ? 'Pupuk & Pestisida' : 'Kasbon' }}</h2>
<p>{{ $debt->issued_on->format('d/m/Y') }} / {{ $debt->description }}</p>
<p>Total biaya: Rp{{ number_format($debt->total_cost, 0, ',', '.') }} | {{ $debt->kind === 'fertilizer' ? 'Porsi pekerja (50%)' : 'Pokok kasbon' }}: Rp{{ number_format($debt->principal, 0, ',', '.') }} | Sisa: <strong>Rp{{ number_format($debt->balance(), 0, ',', '.') }}</strong> <span class="badge badge-secondary">{{ $debt->status() }}</span></p>
@if($debt->kind === 'fertilizer')
<p>Bulan berjalan: {{ $debt->tenorProgress() }}/4 | Porsi biaya pemilik: Rp{{ number_format($debt->total_cost - $debt->principal, 0, ',', '.') }}</p>
@php($installmentBalances = $debt->installmentBalances())
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Tenor</th><th>Bulan</th><th>Tagihan Terjadwal</th><th>Dibayar</th><th>Sisa Tagihan</th></tr></thead><tbody>@foreach($debt->installments as $installment)<tr><td>{{ $installment->sequence }}/4</td><td>{{ $installment->due_month->format('m/Y') }}</td><td>Rp{{ number_format($installment->amount, 0, ',', '.') }}</td><td>Rp{{ number_format($installmentBalances[$installment->id]['paid'], 0, ',', '.') }}</td><td>Rp{{ number_format($installmentBalances[$installment->id]['remaining'], 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
@endif
<details><summary>Riwayat Pembayaran ({{ $debt->payments->count() }})</summary>
<ul class="mt-2">@forelse($debt->payments as $payment)<li>{{ $payment->paid_on->format('d/m/Y') }} / Rp{{ number_format($payment->amount, 0, ',', '.') }} / {{ match ($payment->method) { 'cash' => 'Tunai', 'slip' => 'Potongan Slip', default => 'Transfer' } }} / {{ $payment->notes }} {{ $payment->cancelled_at ? '(Dibatalkan)' : '' }}
@if(!$payment->cancelled_at && !$payment->worker_share_slip_id)@can('menu-access', ['worker_debts', 'update'])<form class="d-inline" method="post" action="{{ route('worker-debts.cancel-payment', $payment->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan Pembayaran</button></form>@endcan @endif
</li>@empty<li>Belum ada pembayaran.</li>@endforelse</ul>
</details>
@can('menu-access', ['worker_debts', 'update'])
@if(!$debt->cancelled_at && $debt->balance() > 0)
<details class="mt-2"><summary>Catat Pembayaran Manual</summary><form class="mt-2" method="post" action="{{ route('worker-debts.pay', $debt->id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="form-row">
<div class="form-group col-md-3"><label for="paid-{{ $debt->id }}">Tanggal Bayar</label><input class="form-control" id="paid-{{ $debt->id }}" name="paid_on" type="date" min="{{ $debt->issued_on->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-3"><label for="amount-{{ $debt->id }}">Nominal (Rp)</label><input class="form-control" id="amount-{{ $debt->id }}" name="amount" type="number" min="1" max="{{ $debt->balance() }}" step="1" required></div>
<div class="form-group col-md-3"><label for="method-{{ $debt->id }}">Metode</label><select class="form-control" id="method-{{ $debt->id }}" name="method" required><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></div>
<div class="form-group col-md-3"><label for="notes-{{ $debt->id }}">Catatan</label><input class="form-control" id="notes-{{ $debt->id }}" name="notes" maxlength="500"></div>
</div><button class="btn btn-primary">Simpan Pembayaran</button><p class="text-muted small mt-2">Catatan ini memperbarui saldo utang. Buku kas tidak dicatat otomatis.</p></form></details>
@endif
@if(!$debt->cancelled_at)<form class="mt-2" method="post" action="{{ route('worker-debts.cancel', $debt->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan Tagihan</button></form>@endif
@endcan
</section>
@empty<section class="panel">Belum ada tagihan sesuai filter.</section>@endforelse
@include('admin.pagination', ['paginator' => $debts])
@endsection
