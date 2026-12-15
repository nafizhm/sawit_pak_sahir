<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Rekap Semua Penjualan</title><style>
@page{margin:22px}body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#18352b}h1{font-size:18px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #aab8b1;padding:5px;text-align:left}th{background:#eaf1ed}.number{text-align:right}.muted{color:#64756d}
</style></head>
<body>
<h1>Laporan Rekap Semua Penjualan</h1>
<p>Urut waktu input terbaru. Periode: {{ $filters['from'] ?: 'semua' }} s.d. {{ $filters['to'] ?: 'semua' }} · Pekerja: {{ $filters['worker_id'] ?: 'semua' }} · Pencarian: {{ $filters['search'] ?: '—' }}</p>
<p class="muted">Nilai angkut menggunakan tarif transaksi. Pengeluaran biaya angkut direkam saat pengiriman dikonfirmasi.</p>
<table><thead><tr><th>Waktu input</th><th>Tanggal jual</th><th>Pekerja</th><th>Tujuan jual</th><th>Berat kg</th><th>Harga/kg</th><th>Penjualan kotor</th><th>Tarif angkut/kg</th><th>Biaya angkut</th><th>Status kirim</th><th>Pengeluaran tercatat</th><th>Slip</th></tr></thead><tbody>
@php($totalWeight = 0)
@php($totalSales = 0)
@php($totalShipping = 0)
@foreach($sales as $sale)
    @php($shippingAmount = \App\Models\HarvestSale::calculateTotal((string) $sale->quantity_kg, $sale->shippingRate()))
    @php($totalWeight += (float) $sale->quantity_kg)
    @php($totalSales += $sale->total_amount)
    @php($totalShipping += $shippingAmount)
    <tr><td>{{ $sale->created_at->format('d/m/Y H:i') }}</td><td>{{ $sale->sale_date->format('d/m/Y') }}</td><td>{{ $sale->harvest->worker->name }}</td><td>{{ $sale->buyer_name }}</td><td class="number">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }}</td><td class="number">{{ number_format($sale->unit_price, 0, ',', '.') }}</td><td class="number">{{ number_format($sale->total_amount, 0, ',', '.') }}</td><td class="number">{{ number_format($sale->shippingRate(), 0, ',', '.') }}</td><td class="number">{{ number_format($shippingAmount, 0, ',', '.') }}</td><td>{{ $sale->shipped_at ? 'Sudah dikirim' : 'Belum dikirim' }}</td><td>{{ $sale->shippingExpense ? 'Sudah dicatat' : 'Belum dicatat' }}</td><td>{{ $sale->activeSlip?->number ?? 'Tidak tersedia' }}</td></tr>
@endforeach
<tr><th colspan="4">TOTAL</th><th class="number">{{ number_format($totalWeight, 2, ',', '.') }}</th><th></th><th class="number">{{ number_format($totalSales, 0, ',', '.') }}</th><th></th><th class="number">{{ number_format($totalShipping, 0, ',', '.') }}</th><th colspan="3"></th></tr>
</tbody></table>
</body></html>
