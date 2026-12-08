<form method="post" action="{{ $item->exists ? route('sale-payments.update', [$sale->id, $item->id]) : route('sale-payments.store', $sale->id) }}" data-master-form>
    @csrf @if($item->exists) @method('PATCH') @endif
    <div class="modal-header"><h2 id="master-modal-title" class="modal-title h5">{{ $item->exists ? 'Edit Pembayaran' : 'Tambah Pembayaran / Termin' }}</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body harvest-form">
        <div class="alert alert-danger" data-master-errors role="alert" tabindex="-1" hidden></div>
        <div class="alert alert-light border mb-0"><strong>{{ $sale->invoice_number }}</strong><p class="small">{{ $sale->buyer_name }}</p><p>Sisa tagihan: Rp {{ number_format($sale->balance(), 0, ',', '.') }}</p></div>
        <div><label for="payment-date">Tanggal Pembayaran</label><input id="payment-date" name="paid_on" type="date" value="{{ $item->paid_on->toDateString() }}" min="{{ $sale->sale_date->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
        <div><label for="payment-amount">Nominal Pembayaran (Rp)</label><input id="payment-amount" name="amount" type="text" inputmode="numeric" data-rupiah-input pattern="[0-9]+(\.[0-9]{3})*" maxlength="15" value="{{ $item->amount ? number_format($item->amount, 0, ',', '.') : '' }}" required><small class="muted">Bisa dibayar sebagian. Total pembayaran tidak boleh melebihi nilai invoice.</small></div>
        <div><label for="payment-method">Metode</label><select id="payment-method" name="method" required>@foreach(\App\Models\SalePayment::METHODS as $key => $label)<option value="{{ $key }}" @selected($item->method === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="payment-reference">Nomor Referensi <span class="muted">(opsional)</span></label><input id="payment-reference" name="reference" maxlength="255" value="{{ $item->reference }}"></div>
        <div><label for="payment-notes">Catatan <span class="muted">(opsional)</span></label><textarea id="payment-notes" name="notes" rows="2" maxlength="500">{{ $item->notes }}</textarea></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit"><span class="spinner-border spinner-border-sm mr-1" data-master-spinner aria-hidden="true" hidden></span><span data-master-save-label>Simpan</span></button></div>
</form>
