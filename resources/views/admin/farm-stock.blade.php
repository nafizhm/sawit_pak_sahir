@extends('admin.layout')
@section('title', 'Stok Pupuk / Pestisida')
@section('section', 'Operasional Kebun')
@section('content')
<div class="page-header"><h1>Stok Pupuk / Pestisida</h1></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="panel mb-3"><h2 class="h5">Saldo Gudang</h2><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Barang</th><th>Stok Tersedia</th><th>Harga Acuan</th></tr></thead><tbody>
@forelse($inputs as $input)<tr><td>{{ $input->name }} {{ $input->active ? '' : '(Nonaktif)' }}</td><td>{{ number_format((float) ($input->movements_sum_quantity ?? 0), 2, ',', '.') }} {{ $input->unit }}</td><td>Rp{{ number_format($input->reference_price, 0, ',', '.') }}/{{ $input->unit }}</td></tr>@empty<tr><td colspan="3">Daftarkan pupuk/pestisida pada Master Data terlebih dahulu.</td></tr>@endforelse
</tbody></table></div></section>
@can('menu-access', ['farm_stock', 'create'])
<details class="panel mb-3" @if($errors->any()) open @endif><summary>Catat Pergerakan Stok</summary>
<form method="post" action="{{ route('farm-stock.store') }}" class="mt-3">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="form-row">
    <div class="form-group col-md-6"><label for="stock-input">Barang</label><select class="form-control" id="stock-input" name="farm_input_id" required><option value="">Pilih barang</option>@foreach($inputs->where('active', true) as $input)<option value="{{ $input->id }}" @selected((string) old('farm_input_id', $inputId) === (string) $input->id)>{{ $input->name }} ({{ $input->unit }})</option>@endforeach</select></div>
    <div class="form-group col-md-3"><label for="movement-on">Tanggal</label><input class="form-control" id="movement-on" type="date" name="movement_on" value="{{ old('movement_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
    <div class="form-group col-md-3"><label for="stock-kind">Jenis</label><select class="form-control" id="stock-kind" name="kind" required>@foreach(['opening' => 'Stok Awal', 'incoming' => 'Barang Masuk', 'usage' => 'Pemakaian'] as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="form-group col-md-6"><label for="stock-quantity">Jumlah (satuan barang)</label><input class="form-control" id="stock-quantity" name="quantity" type="number" min="0.01" step="0.01" max="9999999.99" value="{{ old('quantity') }}" required></div>
    <div class="form-group col-md-6"><label for="stock-price">Harga Aktual per Satuan (Rp)</label><input class="form-control" id="stock-price" name="unit_price" type="number" min="0" step="1" max="999999999" value="{{ old('unit_price') }}" required></div>
    <div class="form-group col-12"><label for="stock-assignment">Penugasan (wajib untuk pemakaian)</label><select class="form-control" id="stock-assignment" name="assignment_id"><option value="">Pilih pekerja / blok</option>@foreach($assignments as $assignment)<option value="{{ $assignment->id }}" @selected((string) old('assignment_id') === (string) $assignment->id)>{{ $assignment->worker->name }} / {{ $assignment->plot->name }} ({{ $assignment->starts_on->format('d/m/Y') }} - {{ $assignment->ends_on?->format('d/m/Y') ?? 'berlanjut' }})</option>@endforeach</select></div>
    <div class="form-group col-12"><label for="stock-notes">Catatan (opsional)</label><textarea class="form-control" id="stock-notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea></div>
</div><button class="btn btn-primary">Simpan Pergerakan</button><p class="text-muted small mt-2">Pemakaian stok dicatat satu kali. Untuk menagihkan porsi pekerja, pilih pemakaian ini pada buku cicilan. Pencatatan stok tidak otomatis mencatat kas.</p>
</form></details>
@endcan
<form class="panel mb-3" method="get" action="{{ route('farm-stock.index') }}"><label for="input-filter">Riwayat barang</label><div class="input-group"><select class="form-control" name="farm_input_id" id="input-filter"><option value="">Semua barang</option>@foreach($inputs as $input)<option value="{{ $input->id }}" @selected((string) $inputId === (string) $input->id)>{{ $input->name }}</option>@endforeach</select><div class="input-group-append"><button class="btn btn-primary">Tampilkan</button></div></div></form>
<section class="panel"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Tanggal / Jenis</th><th>Barang</th><th>Jumlah</th><th>Harga Aktual</th><th>Pekerja / Blok</th><th>Catatan / Koreksi</th></tr></thead><tbody>
@forelse($movements as $movement)<tr><td>{{ $movement->movement_on->format('d/m/Y') }}<div>{{ ['opening' => 'Stok Awal', 'incoming' => 'Masuk', 'usage' => 'Pemakaian', 'reversal' => 'Pembalik'][$movement->kind] }}</div><small>#{{ $movement->id }}</small></td><td>{{ $movement->input_name }}</td><td>{{ number_format((float) $movement->quantity, 2, ',', '.') }} {{ $movement->unit }}</td><td>Rp{{ number_format($movement->unit_price, 0, ',', '.') }}</td><td>{{ $movement->worker?->name ?? '-' }} / {{ $movement->plot?->name ?? '-' }}</td><td>{{ $movement->notes }}
@if($movement->correction)<p class="text-muted">Dibalik oleh #{{ $movement->correction->id }}</p>@elseif($movement->kind !== 'reversal')
@can('menu-access', ['farm_stock', 'update'])<details><summary>Koreksi dengan pembalik</summary><form method="post" action="{{ route('farm-stock.reverse', $movement->id) }}">@csrf<input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><label class="sr-only" for="reverse-{{ $movement->id }}">Alasan koreksi</label><input class="form-control mb-1" id="reverse-{{ $movement->id }}" name="notes" placeholder="Alasan koreksi" maxlength="2000" required><button class="btn btn-sm btn-outline-danger">Catat Pembalik</button></form></details>@endcan
@endif</td></tr>@empty<tr><td colspan="6">Belum ada pergerakan stok.</td></tr>@endforelse
</tbody></table></div>@include('admin.pagination', ['paginator' => $movements])</section>
@endsection
