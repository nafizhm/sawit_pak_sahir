<div class="finance-summary mb-3"><div class="finance-total"><span>Total Invoice</span><strong>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</strong></div><div class="finance-total"><span>Sudah Dibayar</span><strong class="text-primary">Rp {{ number_format($sale->paidAmount(), 0, ',', '.') }}</strong></div><div class="finance-total"><span>Sisa Tagihan</span><strong class="text-danger">Rp {{ number_format($sale->balance(), 0, ',', '.') }}</strong></div></div>
<section class="panel"><div class="finance-record-top"><strong>{{ $sale->paymentStatus() }}</strong><span class="muted small">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }} kg · Diambil {{ $sale->pickup_date->format('d/m/Y') }}</span></div>@if($sale->due_date)<p class="muted small mt-1">Jatuh tempo: {{ $sale->due_date->format('d/m/Y') }}</p>@endif</section>
@can('menu-access', ['sale_payments', 'read'])
    <section class="panel operating-table-panel">
        <div class="page-header"><h2>Riwayat Pembayaran / Termin</h2>
            @can('menu-access', ['sale_payments', 'create'])
                @if($sale->balance() > 0)
                    <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('sale-payments.create', $sale->id) }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Pembayaran</button>
                @endif
            @endcan
        </div>
        <div class="table-responsive"><table class="table table-sm table-striped operating-table"><thead><tr><th>No.</th><th>Tanggal / Metode</th><th>Referensi / Catatan</th><th class="text-right">Nominal</th><th class="operating-narrow text-center">Aksi</th></tr></thead><tbody>
            @forelse($payments as $payment)<tr><td>{{ $loop->iteration }}</td><td>{{ $payment->paid_on->format('d/m/Y') }}<small class="d-block text-muted">{{ \App\Models\SalePayment::METHODS[$payment->method] }}</small></td><td>{{ $payment->reference ?? '-' }}<small class="d-block text-muted">{{ $payment->notes }}</small></td><td class="text-right text-primary operating-narrow">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td><td class="operating-narrow"><div class="operating-row-actions">
                @can('menu-access', ['sale_payments', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('sale-payments.edit', [$sale->id, $payment->id]) }}" aria-label="Edit pembayaran" title="Edit pembayaran"><i class="fas fa-pen" aria-hidden="true"></i></button>@endcan
                @can('menu-access', ['sale_payments', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-master-delete="{{ route('sale-payments.destroy', [$sale->id, $payment->id]) }}" data-name="Pembayaran Rp {{ number_format($payment->amount, 0, ',', '.') }} untuk {{ $sale->invoice_number }}" aria-label="Hapus pembayaran" title="Hapus pembayaran"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>@endcan
            </div></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran. Tambahkan pembayaran pertama atau uang muka.</td></tr>@endforelse
        </tbody></table></div>
    </section>
@else<div class="alert alert-info">Anda belum memiliki izin melihat rincian pembayaran. Hubungi admin untuk mengatur Hak Akses.</div>@endcan
