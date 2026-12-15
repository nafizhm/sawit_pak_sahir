<section class="panel operating-table-panel"><div class="table-responsive">
    <table class="table table-sm table-striped table-hover operating-table mb-0">
        <thead><tr><th class="operating-narrow">No.</th><th>Invoice / Pembeli</th><th>Hasil Panen</th><th class="operating-narrow text-right">Total</th><th class="operating-narrow text-right">Dibayar</th><th class="operating-narrow text-right">Sisa</th><th>Status</th><th class="operating-narrow text-center">Aksi</th></tr></thead>
        <tbody>@forelse($sales as $sale)<tr>
            <td>{{ $sales->firstItem() + $loop->index }}</td>
            <td><a href="{{ route('harvest-sales.show', $sale->id) }}">{{ $sale->invoice_number }}</a><div>{{ $sale->buyer_name }}</div><small class="d-block text-muted">Angkut Rp{{ number_format($sale->shippingRate(), 0, ',', '.') }}/kg / {{ $sale->transporter_name ?? 'Belum diisi' }} / {{ $sale->transporter_phone }}</small><small class="text-muted">{{ $sale->sale_date->format('d/m/Y') }}</small></td>
            <td>{{ $sale->harvest->plot->name }}<small class="d-block text-muted">{{ $sale->harvest->worker->name }} &middot; {{ number_format((float) $sale->quantity_kg, 2, ',', '.') }} kg</small><small class="d-block text-muted">Diambil: {{ $sale->pickup_date->format('d/m/Y') }}</small></td>
            <td class="operating-narrow text-right">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
            <td class="operating-narrow text-right text-primary">Rp {{ number_format($sale->paidAmount(), 0, ',', '.') }}</td>
            <td class="operating-narrow text-right text-danger">Rp {{ number_format($sale->balance(), 0, ',', '.') }}</td>
            <td><span class="badge {{ $sale->balance() === 0 ? 'badge-success' : ($sale->paidAmount() > 0 ? 'badge-warning' : 'badge-secondary') }}">{{ $sale->paymentStatus() }}</span><small class="d-block {{ $sale->shipped_at ? 'text-success' : 'text-muted' }}">{{ $sale->shipped_at ? 'Sudah Dikirim' : 'Belum Dikirim' }}</small></td>
            <td class="operating-narrow"><div class="operating-row-actions">
                @can('menu-access', ['harvest_sales', 'update'])<button class="btn btn-sm {{ $sale->shipped_at ? 'btn-outline-success' : 'btn-outline-secondary' }}" type="button" data-sale-shipping="{{ route('harvest-sales.shipping', $sale->id) }}" data-shipped="{{ $sale->shipped_at ? '1' : '0' }}" data-invoice="{{ $sale->invoice_number }}" title="{{ $sale->shipped_at ? 'Batalkan status pengiriman' : 'Tandai sudah dikirim' }}" aria-label="{{ $sale->shipped_at ? 'Batalkan status pengiriman' : 'Tandai sudah dikirim' }}"><i class="fas fa-truck" aria-hidden="true"></i></button>@endcan
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('harvest-sales.invoice', $sale->id) }}" target="_blank" rel="noopener" title="Cetak invoice" aria-label="Cetak invoice"><i class="fas fa-print" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('harvest-sales.show', $sale->id) }}" title="Pembayaran dan riwayat" aria-label="Pembayaran dan riwayat"><i class="fas fa-wallet" aria-hidden="true"></i></a>
                @can('menu-access', ['harvest_sales', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('harvest-sales.edit', $sale->id) }}" title="Edit penjualan" aria-label="Edit penjualan"><i class="fas fa-pen" aria-hidden="true"></i></button>@endcan
                @can('menu-access', ['harvest_sales', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-master-delete="{{ route('harvest-sales.destroy', $sale->id) }}" data-name="{{ $sale->invoice_number }}" title="Hapus penjualan" aria-label="Hapus penjualan"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>@endcan
            </div></td>
        </tr>@empty<tr><td colspan="8" class="text-center text-muted py-4">Belum ada penjualan pada bulan ini.</td></tr>@endforelse</tbody>
    </table>
</div>@include('admin.pagination', ['paginator' => $sales])</section>
