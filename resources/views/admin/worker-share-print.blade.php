<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $slip->number }} · Bagi Hasil</title>@include('admin.worker-share-document-style')</head>
<body>
    @if(!$pdf)<div class="print-toolbar"><button type="button" data-print-invoice>Cetak Slip</button><a href="{{ route('worker-shares.pdf', $slip->id) }}">Unduh PDF</a><a href="{{ route('worker-shares.show', $slip->id) }}">Kembali</a></div>@endif
    <header class="document-header"><div class="brand">{{ config('app.name') }}</div><h1>Laporan Bagi Hasil</h1><p class="document-subtitle">Rincian transaksi dan pembagian hasil pekerja serta pemilik kebun</p></header>
    @include('admin.worker-share-summary')
    <table class="signatures"><tr><td><div class="signature-space"></div><div class="signature-line">Pekerja<br><strong>{{ $slip->worker_name }}</strong></div></td><td><div class="signature-space"></div><div class="signature-line">Pemilik / Pengelola<br><strong>{{ config('app.name') }}</strong></div></td></tr></table>
    @if(!$pdf)<script src="{{ asset('invoice.js') }}"></script>@endif
</body>
</html>
