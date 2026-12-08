<form method="post" action="{{ $item->exists ? route('harvest-sales.update', $item->id) : route('harvest-sales.store') }}" data-master-form>
    @csrf @if($item->exists) @method('PATCH') @endif
    <div class="modal-header"><h2 id="master-modal-title" class="modal-title h5">{{ $item->exists ? 'Edit Penjualan' : 'Tambah Penjualan' }}</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body harvest-form">
        <div class="alert alert-danger" data-master-errors role="alert" tabindex="-1" hidden></div>
        @if($harvests->isEmpty())<div class="alert alert-warning">Belum ada stok hasil panen yang tersedia. Catat panen terlebih dahulu.</div>@endif
        <div><label for="sale-harvest">Ambil dari Hasil Panen</label><select id="sale-harvest" name="harvest_id" required @disabled($item->exists)><option value="">Pilih hasil panen</option>@foreach($harvests as $harvest)<option value="{{ $harvest->id }}" data-stock="{{ $harvest->availableHundredths($item->id) }}" @selected($item->harvest_id === $harvest->id)>{{ $harvest->plot->name }} / {{ $harvest->worker->name }} / {{ $harvest->harvested_on->format('d/m/Y') }} — Sisa {{ number_format($harvest->availableHundredths($item->id) / 100, 2, ',', '.') }} kg</option>@endforeach</select>@if($item->exists)<input type="hidden" name="harvest_id" value="{{ $item->harvest_id }}">@endif</div>
        <div><label for="sale-buyer">Nama Pembeli / Pabrik</label><input id="sale-buyer" name="buyer_name" value="{{ $item->buyer_name }}" maxlength="255" required></div>
        <div><label for="sale-phone">Telepon Pembeli <span class="muted">(opsional)</span></label><input id="sale-phone" type="tel" name="buyer_phone" value="{{ $item->buyer_phone }}" maxlength="24"></div>
        <div><label for="sale-date">Tanggal Penjualan</label><input id="sale-date" type="date" name="sale_date" value="{{ $item->sale_date->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
        <div><label for="sale-pickup">Tanggal Pengambilan Barang</label><input id="sale-pickup" type="date" name="pickup_date" value="{{ $item->pickup_date->toDateString() }}" required></div>
        <div><label for="sale-quantity">Jumlah Diambil (kg)</label><input id="sale-quantity" type="number" inputmode="decimal" name="quantity_kg" min="0.01" max="9999999.99" step="0.01" value="{{ $item->quantity_kg }}" required><small class="muted">Bisa mengambil sebagian. Stok berkurang setelah penjualan disimpan.</small></div>
        <div><label for="sale-price">Harga per kg (Rp)</label><input id="sale-price" type="text" name="unit_price" data-rupiah-input inputmode="numeric" pattern="[0-9]+(\.[0-9]{3})*" maxlength="11" value="{{ $item->unit_price ? number_format($item->unit_price, 0, ',', '.') : '' }}" required></div>
        <div class="alert alert-light border mb-0">Total Penjualan: <strong data-sale-total>Rp {{ number_format($item->total_amount ?? 0, 0, ',', '.') }}</strong></div>
        <div><label for="sale-due">Jatuh Tempo <span class="muted">(opsional)</span></label><input id="sale-due" type="date" name="due_date" value="{{ $item->due_date?->toDateString() }}"></div>
        <div><label for="sale-notes">Catatan <span class="muted">(opsional)</span></label><textarea id="sale-notes" name="notes" rows="2" maxlength="2000">{{ $item->notes }}</textarea></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit" @disabled($harvests->isEmpty())><span class="spinner-border spinner-border-sm mr-1" data-master-spinner aria-hidden="true" hidden></span><span data-master-save-label>Simpan</span></button></div>
</form>
