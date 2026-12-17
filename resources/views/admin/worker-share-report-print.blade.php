<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Bagi Hasil</title>
    <style>
        @page { margin: 30px 30px 44px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.5; color: #253c33; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .header { border-bottom: 3px solid #286445; margin-bottom: 15px; }
        .header td { padding: 0 0 12px; vertical-align: bottom; }
        .brand { color: #286445; font-size: 11px; font-weight: bold; letter-spacing: 1px; }
        h1 { font-size: 23px; line-height: 1.2; color: #183c2d; margin: 6px 0 4px; }
        .subtitle, .muted { color: #65766e; }
        .header-meta { width: 31%; text-align: right; font-size: 8px; }
        .eyebrow { color: #65766e; font-size: 8px; text-transform: uppercase; letter-spacing: .6px; }
        .period { font-size: 11px; font-weight: bold; margin: 3px 0; }
        .filters { background: #f1f5f2; border: 1px solid #dce5df; padding: 8px 11px; margin-bottom: 13px; }
        .metrics { margin-bottom: 16px; }
        .metrics td { width: 25%; border: 1px solid #dce5df; padding: 11px 12px; vertical-align: top; }
        .metrics .featured { background: #edf5ef; border-top: 3px solid #286445; }
        .metrics .outstanding { background: #fff8ec; border-top: 3px solid #b78737; }
        .metric-value { font-size: 17px; font-weight: bold; color: #1e4934; margin: 4px 0 3px; }
        .outstanding .metric-value { color: #805b1c; }
        .metric-detail { color: #65766e; font-size: 8px; }
        .section-title { font-size: 11px; font-weight: bold; color: #234b36; margin: 0 0 3px; }
        .table-caption { font-size: 8px; color: #65766e; margin: 0 0 7px; }
        .report { table-layout: auto; font-size: 9px; line-height: 1.45; }
        .report th { background: #edf2ee; color: #355543; padding: 7px 4px; border: 1px solid #d7e1da; text-align: center; font-weight: bold; }
        .report .group th { background: #286445; color: #fff; border-color: #3f7859; padding: 7px 4px; }
        .report td { border: 1px solid #e0e7e2; padding: 9px 4px; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        .report tbody tr:nth-child(even) { background: #f7f9f7; }
        .report .number { text-align: right; }
        .report .emphasis { font-weight: bold; color: #205437; background: #f0f6f1; }
        .report .secondary { display: block; color: #65766e; font-size: 7px; margin-top: 3px; }
        .report .total td { background: #e7efe9; color: #1f4933; font-weight: bold; border-top: 2px solid #286445; padding: 9px 4px; }
        .status { display: inline-block; font-size: 7px; line-height: 1.4; padding: 3px 5px; border: 1px solid #d9e2dc; background: #f1f4f2; color: #54675b; }
        .status-paid { background: #e9f3eb; color: #286445; border-color: #c8dece; }
        .status-partial { background: #fff5e2; color: #825b1b; border-color: #ead8b2; }
        .status-cancelled { background: #fbeeee; color: #963c3c; border-color: #ebcdcd; }
        .empty { text-align: center; padding: 25px !important; color: #65766e; }
        .notes { margin-top: 13px; padding: 9px 12px; border-left: 3px solid #a5beac; background: #f7f9f7; color: #5a6d61; font-size: 8px; page-break-inside: avoid; }
        .notes strong { color: #355543; }
        .footer { position: fixed; bottom: -27px; left: 0; right: 0; border-top: 1px solid #dce5df; padding-top: 6px; font-size: 7px; color: #76847c; }
        .footer td:last-child { text-align: right; }
        .page-number:before { content: counter(page); }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    @php
        $active = $slips->whereNull('cancelled_at');
        $totalPaid = $active->sum(fn ($slip) => $slip->paidAmount());
        $totalBalance = $active->sum(fn ($slip) => $slip->balance());
        $statusLabels = ['all' => 'Semua status aktif', 'unpaid' => 'Belum dibayar', 'partial' => 'Dibayar sebagian', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'];
    @endphp

    <div class="footer">
        <table><tr><td>{{ config('app.name') }} &middot; Laporan Bagi Hasil</td><td>Dicetak {{ now()->format('d/m/Y H:i') }} &nbsp; / &nbsp; Halaman <span class="page-number"></span></td></tr></table>
    </div>

    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ config('app.name') }}</div>
                <h1>Laporan Bagi Hasil</h1>
                <div class="subtitle">Rekap pembagian hasil pekerja dan pemilik kebun</div>
            </td>
            <td class="header-meta">
                <div class="eyebrow">Periode penjualan</div>
                <div class="period">{{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</div>
                <div>Status: {{ $statusLabels[$filters['status']] ?? $filters['status'] }}</div>
            </td>
        </tr>
    </table>

    <div class="filters">
        <strong>Pekerja:</strong> {{ !empty($filters['worker_id']) ? ($slips->first()?->worker_name ?? 'Tidak ada slip sesuai filter pekerja') : 'Semua pekerja' }}
        &nbsp;&nbsp; / &nbsp;&nbsp; <strong>{{ number_format($slips->count(), 0, ',', '.') }}</strong> slip ditampilkan
        &nbsp;&nbsp; / &nbsp;&nbsp; <strong>{{ number_format($active->sum(fn ($slip) => (float) $slip->quantity_kg), 2, ',', '.') }} kg</strong> berat aktif
    </div>

    <table class="metrics">
        <tr>
            <td>
                <div class="eyebrow">Total penjualan</div>
                <div class="metric-value">Rp{{ number_format($active->sum('gross_amount'), 0, ',', '.') }}</div>
                <div class="metric-detail">{{ number_format($active->count(), 0, ',', '.') }} slip aktif dalam periode</div>
            </td>
            <td class="featured">
                <div class="eyebrow">Bersih pekerja</div>
                <div class="metric-value">Rp{{ number_format($active->sum('net_payable'), 0, ',', '.') }}</div>
                <div class="metric-detail">Setelah cicilan pupuk dan kasbon</div>
            </td>
            <td>
                <div class="eyebrow">Bagian pemilik</div>
                <div class="metric-value">Rp{{ number_format($active->sum('owner_share'), 0, ',', '.') }}</div>
                <div class="metric-detail">Sebelum biaya pupuk pemilik</div>
            </td>
            <td class="outstanding">
                <div class="eyebrow">Sisa pencairan pekerja</div>
                <div class="metric-value">Rp{{ number_format($totalBalance, 0, ',', '.') }}</div>
                <div class="metric-detail">Dicairkan: Rp{{ number_format($totalPaid, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian transaksi</div>
    <p class="table-caption">Diurutkan berdasarkan tanggal penjualan. Seluruh nominal dalam rupiah (Rp); berat dalam kilogram (kg).</p>
    <table class="report">
        <colgroup>
            <col style="width: 9%"><col style="width: 15%"><col style="width: 6%">
            <col style="width: 8%"><col style="width: 7%"><col style="width: 7%"><col style="width: 6%">
            <col style="width: 9%"><col style="width: 9%"><col style="width: 8%"><col style="width: 8%"><col style="width: 8%">
        </colgroup>
        <thead>
            <tr class="group">
                <th colspan="3" style="width: 30%">Identitas transaksi</th>
                <th colspan="2" style="width: 15%">Penjualan &amp; biaya</th>
                <th colspan="2" style="width: 13%">Potongan pekerja</th>
                <th colspan="2" style="width: 18%">Pembagian hasil</th>
                <th colspan="2" style="width: 16%">Pencairan pekerja</th>
                <th rowspan="2" style="width: 8%">Status</th>
            </tr>
            <tr>
                <th style="width: 9%">Tanggal / Slip</th><th style="width: 15%">Pekerja / Blok / Pembeli</th><th style="width: 6%">Berat<br>(kg)</th>
                <th style="width: 8%">Penjualan</th><th style="width: 7%">Angkut</th><th style="width: 7%">Cicilan<br>pupuk</th><th style="width: 6%">Kasbon</th>
                <th style="width: 9%">Bersih<br>pekerja</th><th style="width: 9%">Pemilik<br>sebelum pupuk</th><th style="width: 8%">Dicairkan</th><th style="width: 8%">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($slips as $slip)
                @php($status = $slip->status())
                <tr>
                    <td><strong>{{ $slip->sale_date->format('d/m/Y') }}</strong><span class="secondary">{{ $slip->number }}</span></td>
                    <td><strong>{{ $slip->worker_name }}</strong><span class="secondary">Blok: {{ $slip->plot_name }}<br>Pembeli: {{ $slip->buyer_name }}</span></td>
                    <td class="number">{{ number_format((float) $slip->quantity_kg, 2, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->gross_amount, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->shipping_amount, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->fertilizer_deduction, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->cash_advance_deduction, 0, ',', '.') }}</td>
                    <td class="number emphasis">{{ number_format($slip->net_payable, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->owner_share, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->paidAmount(), 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($slip->balance(), 0, ',', '.') }}</td>
                    <td><span @class(['status', 'status-paid' => $status === 'Lunas', 'status-partial' => $status === 'Dibayar Sebagian', 'status-cancelled' => $status === 'Dibatalkan'])>{{ $status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="12" class="empty">Belum ada slip sesuai filter yang dipilih.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">TOTAL AKTIF</td>
                <td class="number">{{ number_format($active->sum(fn ($slip) => (float) $slip->quantity_kg), 2, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('gross_amount'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('shipping_amount'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('fertilizer_deduction'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('cash_advance_deduction'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('net_payable'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($active->sum('owner_share'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($totalPaid, 0, ',', '.') }}</td>
                <td class="number">{{ number_format($totalBalance, 0, ',', '.') }}</td>
                <td>&mdash;</td>
            </tr>
        </tbody>
    </table>

    <div class="notes">
        <strong>Catatan laporan</strong><br>
        Ringkasan dan total hanya menghitung slip aktif; slip yang dibatalkan tidak termasuk perhitungan.<br>
        Bagian pemilik ditampilkan sebelum biaya pupuk pemilik. Laporan ini mencakup slip skema cicilan; transaksi lama tetap tercatat pada rekap bulanan.
    </div>
</body>
</html>
