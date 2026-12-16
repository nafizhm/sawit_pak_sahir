@extends('admin.layout')
@section('title', 'Transaksi Panen Terpadu')
@section('section', 'Panen dan Bagi Hasil')
@section('content')
<div class="page-header"><div><h1>Transaksi Panen Terpadu</h1><p class="text-muted">Catat penjualan dan slip bagi hasil berdasarkan berat timbangan pabrik atau pembeli.</p></div></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="panel" method="post" action="{{ route('integrated-harvests.store') }}" enctype="multipart/form-data" data-integrated-form data-preview-url="{{ route('integrated-harvests.preview') }}">@csrf
<input type="hidden" name="request_token" value="{{ old('request_token', (string) \Illuminate\Support\Str::uuid()) }}"><input type="hidden" name="preview_token" value="">
<fieldset><legend class="h5">Pekerja dan Bidang</legend><div class="form-row">
<div class="form-group col-md-4"><label for="transaction-worker">Pekerja</label><select class="form-control" id="transaction-worker" name="worker_choice" required><option value="">Pilih pekerja</option>@foreach($assignments->pluck('worker')->unique('id')->sortBy('name') as $worker)<option value="{{ $worker->id }}" @selected((string) old('worker_choice') === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
<div class="form-group col-md-4"><label for="transaction-harvest-date">Tanggal Panen</label><input class="form-control" id="transaction-harvest-date" name="harvested_on" type="date" value="{{ old('harvested_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-4"><label for="transaction-assignment">Blok / Penugasan</label><select class="form-control" id="transaction-assignment" name="assignment_id" required><option value="">Pilih pekerja dan tanggal</option>@foreach($assignments as $assignment)<option value="{{ $assignment->id }}" data-worker="{{ $assignment->worker_id }}" data-start="{{ $assignment->starts_on->toDateString() }}" data-end="{{ $assignment->ends_on?->toDateString() }}" @selected((string) old('assignment_id') === (string) $assignment->id)>{{ $assignment->plot->name }} / {{ $assignment->supervisor->name }}</option>@endforeach</select></div>
</div><p class="text-muted small mb-3">Pilih pekerja dan bidang asal panen. Masukkan berat sesuai nota timbangan pabrik atau pembeli. Setiap nota dicatat sebagai transaksi penjualan tersendiri.</p></fieldset>

<h2 class="h5 mt-3 mb-3">Penjualan dan Angkut</h2><div class="form-row">
<div class="form-group col-md-6"><label for="transaction-buyer">Pembeli PKS / Agen</label><select class="form-control" id="transaction-buyer" name="buyer_id"><option value="">Input pembeli manual</option>@foreach($buyers as $buyer)<option value="{{ $buyer->id }}" data-name="{{ $buyer->name }}" data-phone="{{ $buyer->phone }}" @selected((string) old('buyer_id') === (string) $buyer->id)>{{ $buyer->name }}</option>@endforeach</select></div>
<div class="form-group col-md-6"><label for="transaction-buyer-name">Nama Pembeli</label><input class="form-control" id="transaction-buyer-name" name="buyer_name" value="{{ old('buyer_name') }}" maxlength="255" required></div>
<div class="form-group col-md-4"><label for="transaction-buyer-phone">Telepon Pembeli (opsional)</label><input class="form-control" id="transaction-buyer-phone" name="buyer_phone" value="{{ old('buyer_phone') }}" maxlength="24"></div>
<div class="form-group col-md-4"><label for="transaction-sale-date">Tanggal Jual</label><input class="form-control" id="transaction-sale-date" name="sale_date" type="date" value="{{ old('sale_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
<div class="form-group col-md-4"><label for="transaction-quantity">Berat Timbangan Pembeli (kg)</label><input class="form-control" id="transaction-quantity" name="quantity_kg" type="number" min="0.01" step="0.01" max="9999999.99" value="{{ old('quantity_kg') }}" required></div>
<div class="form-group col-md-4"><label for="transaction-price">Harga Jual per kg (Rp)</label><input class="form-control" id="transaction-price" name="unit_price" type="number" min="1" max="999999999" step="1" value="{{ old('unit_price') }}" required></div>
<div class="form-group col-md-4"><label for="transaction-shipping">Tarif Angkut per kg (Rp)</label><input class="form-control" id="transaction-shipping" name="shipping_rate" type="number" min="0" max="999999999" step="1" value="{{ old('shipping_rate', 250) }}" required></div>
<div class="form-group col-md-6"><label for="transaction-driver">Nama Pengangkut (opsional)</label><input class="form-control" id="transaction-driver" name="transporter_name" value="{{ old('transporter_name') }}" maxlength="255"></div>
<div class="form-group col-md-6"><label for="transaction-driver-phone">WA Pengangkut (opsional)</label><input class="form-control" id="transaction-driver-phone" name="transporter_phone" type="tel" value="{{ old('transporter_phone') }}" maxlength="24"></div>
<div class="form-group col-md-6"><label for="transaction-note">Foto / Dokumen Nota (opsional)</label><input class="form-control-file" id="transaction-note" name="attachment" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><small class="text-muted">JPG, PNG, WebP, PDF; maksimal 5 MB.</small></div>
<div class="form-group col-md-6"><label for="transaction-notes">Catatan (opsional)</label><textarea class="form-control" id="transaction-notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea></div>
</div>
<div class="alert alert-danger" data-preview-error role="alert" hidden></div><section class="panel border mb-3" data-preview-output aria-live="polite"></section>
<div class="d-flex flex-wrap" style="gap: .5rem"><button class="btn btn-outline-primary" type="button" data-run-preview>Tampilkan Simulasi</button><button class="btn btn-primary" type="submit" data-save-transaction disabled>Simpan &amp; Proses</button><button class="btn btn-secondary" type="reset">Reset</button></div>
</form>
@endsection
@push('scripts')<script src="{{ asset('integrated-harvest.js') }}"></script>@endpush
