@extends('admin.layout')
@section('title', 'Riwayat Harga Pembeli')
@section('section', 'Operasional Kebun')
@section('content')
<div class="page-header"><h1>Riwayat Harga Pembeli</h1></div>
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form class="panel mb-3" method="get" action="{{ route('buyer-prices.index') }}">
    <div class="form-row align-items-end">
        <div class="form-group col-md-5"><label for="filter-buyer">Pembeli</label><select class="form-control" id="filter-buyer" name="buyer_id"><option value="">Semua pembeli</option>@foreach($buyers as $buyer)<option value="{{ $buyer->id }}" @selected((string) $buyerId === (string) $buyer->id)>{{ $buyer->name }}</option>@endforeach</select></div>
        <div class="form-group col-md-4"><label for="price-date">Harga acuan pada tanggal</label><input class="form-control" id="price-date" name="on_date" type="date" value="{{ $date }}" required></div>
        <div class="form-group col-md-3"><button class="btn btn-primary">Tampilkan</button></div>
    </div>
</form>
<section class="panel mb-3"><h2 class="h5">Harga acuan {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h2>
    @foreach($buyers->when($buyerId, fn ($items) => $items->where('id', $buyerId)) as $buyer)<p>{{ $buyer->name }}: <strong>{{ $buyer->prices->first() ? 'Rp'.number_format($buyer->prices->first()->unit_price, 0, ',', '.').'/kg' : 'Belum ada harga' }}</strong> {{ $buyer->active ? '' : '(Nonaktif)' }}</p>@endforeach
</section>
@can('menu-access', ['buyer_prices', 'create'])
<details class="panel mb-3" @if($errors->any()) open @endif><summary>Tambah Harga Berlaku</summary>
<form method="post" action="{{ route('buyer-prices.store') }}" class="mt-3">@csrf
    <div class="form-row">
        <div class="form-group col-md-5"><label for="buyer-id">Pembeli aktif</label><select class="form-control" id="buyer-id" name="buyer_id" required><option value="">Pilih pembeli</option>@foreach($buyers->where('active', true) as $buyer)<option value="{{ $buyer->id }}" @selected((string) old('buyer_id', $buyerId) === (string) $buyer->id)>{{ $buyer->name }}</option>@endforeach</select></div>
        <div class="form-group col-md-3"><label for="effective-on">Berlaku mulai</label><input class="form-control" id="effective-on" name="effective_on" type="date" value="{{ old('effective_on', today()->toDateString()) }}" required></div>
        <div class="form-group col-md-4"><label for="unit-price">Harga per kg (Rp)</label><input class="form-control" id="unit-price" name="unit_price" type="number" min="1" max="999999999" step="1" value="{{ old('unit_price') }}" required></div>
    </div><button class="btn btn-primary">Simpan Harga</button>
    <p class="text-muted small mt-2">Harga baru tidak mengubah transaksi yang telah disimpan. Satu harga berlaku per pembeli per tanggal.</p>
</form></details>
@endcan
<section class="panel"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Pembeli</th><th>Berlaku Mulai</th><th>Harga/kg</th></tr></thead><tbody>
@forelse($prices as $price)<tr><td>{{ $price->buyer->name }}</td><td>{{ $price->effective_on->format('d/m/Y') }}</td><td>Rp{{ number_format($price->unit_price, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Belum ada riwayat harga.</td></tr>@endforelse
</tbody></table></div>@include('admin.pagination', ['paginator' => $prices])</section>
@endsection
