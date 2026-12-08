<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->invoice_number }}</title>
    <style>
        @page { margin: 36px; }
        body { font-family: DejaVu Sans, sans-serif; color: #263238; font-size: 10px; line-height: 1.5; }
        h1, h2, h3, p { margin: 0; }
        h1 { font-size: 19px; } h2 { font-size: 22px; } h3 { font-size: 11px; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        td, th { padding: 8px 6px; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        .header { border-bottom: 3px solid #0e78a8; }
        .header td { padding-bottom: 14px; }
        .right { text-align: right; }
        .number { text-align: right; white-space: nowrap; }
        .items td, .items th, .payments td, .payments th { border-bottom: 1px solid #dce3e7; }
        .items th, .payments th, .totals { background: #f0f5f8; }
        .totals { width: 55%; margin-left: 45%; }
        .totals td { padding: 5px 8px; }
        .notes { white-space: pre-wrap; }
        .footer { margin-top: 28px; border-top: 1px solid #dce3e7; padding-top: 12px; color: #66757d; font-size: 8px; }
        thead { display: table-header-group; } tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <table class="header"><tr><td><h1>{{ config('app.name') }}</h1><p>Penjualan Hasil Panen Kelapa Sawit</p></td><td class="right"><h2>INVOICE</h2><strong>{{ $sale->invoice_number }}</strong></td></tr></table>
    <table><tr><td style="width: 48%"><h3>Ditagihkan kepada</h3><strong>{{ $sale->buyer_name }}</strong>@if($sale->buyer_phone)<p>{{ $sale->buyer_phone }}</p>@endif</td><td>
        <table><tr><td>Tanggal Penjualan</td><td class="right">{{ $sale->sale_date->format('d/m/Y') }}</td></tr><tr><td>Pengambilan Barang</td><td class="right">{{ $sale->pickup_date->format('d/m/Y') }}</td></tr>
            @if($sale->due_date)<tr><td>Jatuh Tempo</td><td class="right">{{ $sale->due_date->format('d/m/Y') }}</td></tr>@endif
            <tr><td>Status Pembayaran</td><td class="right"><strong>{{ $sale->paymentStatus() }}</strong></td></tr>
        </table>
    </td></tr></table>
    <table class="items"><thead><tr><th>Uraian / Asal Barang</th><th class="number">Jumlah (kg)</th><th class="number">Harga / kg</th><th class="number">Jumlah</th></tr></thead><tbody><tr>
        <td><strong>Hasil Panen Sawit</strong><p>{{ $sale->harvest->plot->estate->name }} / {{ $sale->harvest->plot->name }}</p><p>Pekerja: {{ $sale->harvest->worker->name }}</p><p>Pengawas: {{ $sale->harvest->supervisor->name }}</p><p>Tanggal panen: {{ $sale->harvest->harvested_on->format('d/m/Y') }}</p></td>
        <td class="number">{{ number_format((float) $sale->quantity_kg, 2, ',', '.') }}</td><td class="number">Rp {{ number_format($sale->unit_price, 0, ',', '.') }}</td><td class="number">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
    </tr></tbody></table>
    <table class="totals"><tr><td>Total Penjualan</td><td class="number">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td></tr><tr><td>Sudah Dibayar</td><td class="number">Rp {{ number_format($sale->paidAmount(), 0, ',', '.') }}</td></tr><tr><td><strong>Sisa Tagihan</strong></td><td class="number"><strong>Rp {{ number_format($sale->balance(), 0, ',', '.') }}</strong></td></tr></table>
    @if($payments->isNotEmpty())
        <h3>Riwayat Pembayaran / Termin</h3><table class="payments"><thead><tr><th>Tanggal</th><th>Metode</th><th>Referensi</th><th class="number">Jumlah</th></tr></thead><tbody>
            @foreach($payments as $payment)<tr><td>{{ $payment->paid_on->format('d/m/Y') }}</td><td>{{ \App\Models\SalePayment::METHODS[$payment->method] }}</td><td>{{ $payment->reference ?? '-' }}</td><td class="number">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td></tr>@endforeach
        </tbody></table>
    @endif
    @if($sale->notes)<h3>Catatan</h3><p class="notes">{{ $sale->notes }}</p>@endif
    <p class="footer">Invoice ini mencatat pengambilan barang dan status pembayaran sesuai data aplikasi.</p>
</body>
</html>
