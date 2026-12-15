<!doctype html><html lang="id"><head><meta charset="utf-8"><title>{{ $slip->number }}</title>@include('admin.worker-share-document-style')</head><body>
@if(!$pdf)<div class="print-toolbar"><button type="button" data-print-invoice>Cetak Slip</button><a href="{{ route('worker-shares.pdf', $slip->id) }}">Unduh PDF</a><a href="{{ route('worker-shares.show', $slip->id) }}">Kembali</a></div>@endif
<h1>{{ config('app.name') }}</h1><h2>SLIP BAGI HASIL PERKEBUNAN</h2>
@include('admin.worker-share-summary')
<table class="signatures"><tr><td>Tanda Tangan Pekerja<br><br><br>________________________<br>{{ $slip->worker_name }}</td><td>Tanda Tangan Pemilik<br><br><br>________________________</td></tr></table>
@if(!$pdf)<script src="{{ asset('invoice.js') }}"></script>@endif
</body></html>
