<div class="modal fade" id="share-detail-{{ $row['worker_id'] }}" tabindex="-1" aria-labelledby="share-detail-title-{{ $row['worker_id'] }}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="share-detail-title-{{ $row['worker_id'] }}">Rincian Bagi hasil — {{ $row['name'] }}</h2>
                    <small class="text-muted">{{ $monthLabel }} · {{ $row['plots'] }}</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <section class="border rounded p-3 mb-3">
                    <h3 class="h6">Ringkasan perhitungan</h3>
                    <div class="row">
                        <div class="col-sm-6"><dl>
                            <dt>Pekerja</dt><dd>{{ $row['name'] }}</dd>
                            <dt>Telepon / alamat</dt><dd>{{ $row['worker']->phone ?: 'Belum diisi' }} / {{ $row['worker']->address ?: 'Belum diisi' }}</dd>
                            <dt>Total panen</dt><dd>{{ number_format($row['weight'], 2, ',', '.') }} kg</dd>
                        </dl></div>
                        <div class="col-sm-6"><dl>
                            <dt>Hasil jual</dt><dd>Rp{{ number_format($row['sales'], 0, ',', '.') }}</dd>
                            <dt>Potongan biaya kirim / pupuk</dt><dd>Rp{{ number_format($row['shipping'], 0, ',', '.') }} / Rp{{ number_format($row['fertilizer'], 0, ',', '.') }}</dd>
                            <dt>Hak bagi hasil pekerja (50%)</dt><dd class="h5 text-primary">Rp{{ number_format($row['share'], 0, ',', '.') }}</dd>
                        </dl></div>
                    </div>
                    <small class="text-muted">50% × (hasil jual − biaya kirim − biaya pupuk), minimal Rp0. Penjualan yang belum dibayar tetap dihitung.</small>
                </section>

                <section class="border rounded p-3 mb-3">
                    <h3 class="h6">Pembayaran bagi hasil ke pekerja</h3>
                    <p><span class="badge {{ $row['payout_status'] === 'Sudah cair' ? 'badge-success' : 'badge-warning' }}">{{ $row['payout_status'] }}</span></p>
                    @if($row['payout'])
                        <p class="mb-1">Pembayaran yang dikonfirmasi: <strong>Rp{{ number_format($row['payout']->amount, 0, ',', '.') }}</strong> pada {{ $row['payout']->paid_on->format('d/m/Y') }}.</p>
                        <p class="text-muted small">Dikonfirmasi oleh {{ $row['payout']->confirmedBy?->name ?? 'Pengguna tidak tersedia' }} pada {{ $row['payout']->updated_at->format('d/m/Y H:i') }}.</p>
                        @if($row['payout_status'] === 'Perlu diperiksa')<div class="alert alert-warning">Perhitungan berubah sejak pembayaran dikonfirmasi. Periksa selisih dan pembayaran ke pekerja sebelum mengonfirmasi kembali.</div>@endif
                    @else
                        <p class="text-muted">Belum ada konfirmasi pembayaran bagi hasil ke pekerja.</p>
                    @endif
                    @can('manage-plantation')
                        @if($row['payout_status'] !== 'Sudah cair' && $row['share'] > 0 && $periodMonth === today()->startOfMonth()->toDateString())
                            <form method="post" action="{{ route('dashboard.payouts.confirm', $row['worker_id']) }}">
                                @csrf
                                <input type="hidden" name="period_month" value="{{ $periodMonth }}">
                                <input type="hidden" name="snapshot_token" value="{{ $row['snapshot_token'] }}">
                                <label for="payout-date-{{ $row['worker_id'] }}">Tanggal dibayarkan ke pekerja</label>
                                <input class="form-control mb-2" id="payout-date-{{ $row['worker_id'] }}" type="date" name="paid_on" min="{{ $periodMonth }}" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required>
                                <p class="text-muted small">Konfirmasikan hanya setelah pekerja menerima total bagi hasil Rp{{ number_format($row['share'], 0, ',', '.') }}. Konfirmasi ini mencatat status pembayaran.</p>
                                <button type="submit" class="btn btn-success">Konfirmasi sudah dibayarkan</button>
                            </form>
                        @endif
                    @endcan
                </section>

                @foreach($row['harvests'] as $harvest)
                    <section class="border rounded p-3 mb-3">
                        <h3 class="h6">Panen {{ $harvest->harvested_on->format('d/m/Y') }} — {{ $harvest->plot->name }}</h3>
                        <div class="row">
                            <div class="col-sm-6"><dl>
                                <dt>Lahan / lokasi</dt><dd>{{ $harvest->plot->estate->name }} / {{ $harvest->plot->estate->location ?: 'Belum diisi' }}</dd>
                                <dt>Bidang</dt><dd>{{ $harvest->plot->name }} ({{ $harvest->plot->code }}) · {{ number_format((float) $harvest->plot->area, 2, ',', '.') }} ha · Tahun tanam {{ $harvest->plot->planting_year ?: 'Belum diisi' }}</dd>
                                <dt>Pengawas</dt><dd>{{ $harvest->supervisor?->name ?? 'Belum ditetapkan' }}</dd>
                                <dt>Penugasan</dt><dd>{{ $harvest->assignment->starts_on->format('d/m/Y') }} — {{ $harvest->assignment->ends_on?->format('d/m/Y') ?? 'Masih berjalan' }}</dd>
                            </dl></div>
                            <div class="col-sm-6"><dl>
                                <dt>Periode panen</dt><dd>{{ $harvest->harvested_on->format('d/m/Y') }} — {{ $harvest->period_end?->format('d/m/Y') ?? '-' }}</dd>
                                <dt>Jumlah panen / tandan</dt><dd>{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg / {{ $harvest->bunch_count ?? 'Belum dicatat' }} tandan</dd>
                                <dt>Stok belum terjual</dt><dd>{{ number_format($harvest->availableHundredths() / 100, 2, ',', '.') }} kg</dd>
                                <dt>Alokasi biaya pupuk panen ini</dt><dd>Rp{{ number_format($row['fertilizer_allocations'][$harvest->id] ?? 0, 0, ',', '.') }}</dd>
                            </dl></div>
                        </div>
                        @if($harvest->notes)<p><strong>Catatan panen:</strong> {{ $harvest->notes }}</p>@endif
                        @if($harvest->assignment->notes)<p><strong>Catatan penugasan:</strong> {{ $harvest->assignment->notes }}</p>@endif
                        @if($harvest->plot->notes)<p><strong>Catatan bidang:</strong> {{ $harvest->plot->notes }}</p>@endif
                        @if($harvest->attachment_path)<a href="{{ route('harvests.attachment', $harvest) }}" target="_blank" rel="noopener">Lihat lampiran panen</a>@endif
                        <small class="d-block text-muted">Dicatat {{ $harvest->created_at?->format('d/m/Y H:i') }} · Diperbarui {{ $harvest->updated_at?->format('d/m/Y H:i') }}</small>

                        <h4 class="h6 mt-3">Penjualan dan pengiriman</h4>
                        @forelse($harvest->sales as $sale)
                            <div class="border-top pt-2 mt-2">
                                <strong>{{ $sale->invoice_number }}</strong> · {{ $sale->sale_date->format('d/m/Y') }}
                                <p class="mb-1">Pembeli: {{ $sale->buyer_name }} · {{ $sale->buyer_phone ?: 'Telepon belum diisi' }}</p>
                                <p class="mb-1">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }} kg × Rp{{ number_format($sale->unit_price, 0, ',', '.') }}/kg = <strong>Rp{{ number_format($sale->total_amount, 0, ',', '.') }}</strong></p>
                                <p class="mb-1">Pembayaran penjualan: {{ $sale->paymentStatus() }} · Diterima Rp{{ number_format($sale->paidAmount(), 0, ',', '.') }} · Sisa Rp{{ number_format($sale->balance(), 0, ',', '.') }}</p>
                                <p class="mb-1">Tanggal pengambilan: {{ $sale->pickup_date->format('d/m/Y') }} · Jatuh tempo: {{ $sale->due_date?->format('d/m/Y') ?? 'Tidak ditetapkan' }}</p>
                                <p class="mb-1">Pengiriman: {{ $sale->shipped_at?->format('d/m/Y H:i') ?? 'Belum dikirim' }} · Ongkos kirim: Rp{{ number_format($sale->shippingExpense?->amount ?? 0, 0, ',', '.') }}</p>
                                @if($sale->notes)<p class="mb-1">Catatan penjualan: {{ $sale->notes }}</p>@endif
                                @can('menu-access', ['sale_payments', 'read'])
                                    <details class="mb-2">
                                        <summary>Riwayat pembayaran pembeli ({{ $sale->payments->count() }} termin)</summary>
                                        <div class="table-responsive"><table class="table table-sm mb-0">
                                            <thead><tr><th>Tanggal</th><th>Nominal</th><th>Metode / referensi</th><th>Catatan</th></tr></thead>
                                            <tbody>@forelse($sale->payments as $payment)
                                                <tr><td>{{ $payment->paid_on->format('d/m/Y') }}</td><td>Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td>{{ \App\Models\SalePayment::METHODS[$payment->method] ?? $payment->method }} / {{ $payment->reference ?: '-' }}</td><td>{{ $payment->notes ?: '-' }}</td></tr>
                                            @empty<tr><td colspan="4">Belum ada pembayaran pembeli.</td></tr>@endforelse</tbody>
                                        </table></div>
                                    </details>
                                @endcan
                            </div>
                        @empty<p class="text-muted">Panen ini belum dijual.</p>@endforelse
                    </section>
                @endforeach

                @can('menu-access', ['operating_expenses', 'read'])
                    <section class="border rounded p-3">
                        <h3 class="h6">Transaksi pengeluaran bidang bulan ini</h3>
                        <p class="text-muted small">Nominal berikut adalah biaya penuh per bidang. Potongan pupuk pekerja mengikuti alokasi berat panen di ringkasan. Pengeluaran lain ditampilkan sebagai informasi dan tidak ikut mengurangi bagi hasil.</p>
                        <div class="table-responsive"><table class="table table-sm mb-0">
                            <thead><tr><th>Tanggal / bidang</th><th>Kategori / keterangan</th><th class="text-right">Nominal</th><th>Dicatat oleh</th></tr></thead>
                            <tbody>@forelse($row['expenses'] as $expense)
                                <tr><td>{{ $expense->transaction_date->format('d/m/Y') }}<small class="d-block">{{ $expense->plot->name }}</small></td><td>{{ $expense->category->name }}<small class="d-block">{{ $expense->description }}</small>@if($expense->attachment_path)<a href="{{ route('operating-expenses.attachment', $expense) }}" target="_blank" rel="noopener">Lampiran biaya</a>@endif</td><td class="text-right">Rp{{ number_format($expense->amount, 0, ',', '.') }}</td><td>{{ $expense->creator?->name ?? 'Belum dicatat' }}</td></tr>
                            @empty<tr><td colspan="4">Belum ada pengeluaran bidang bulan ini.</td></tr>@endforelse</tbody>
                        </table></div>
                    </section>
                @endcan
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
