@extends('admin.layout')
@section('title', 'Log Pengangkut')
@section('section', 'Penjualan Panen')
@section('content')
<div class="page-header"><h1>Log Kontak Pengangkut</h1></div>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<form method="get" action="{{ route('harvest-sales.shipping-log') }}" class="panel mb-3"><div class="form-row align-items-end"><div class="form-group col-md-4"><label for="log-from">Dari</label><input class="form-control" id="log-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div><div class="form-group col-md-4"><label for="log-to">Sampai</label><input class="form-control" id="log-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div><div class="form-group col-md-4"><button class="btn btn-primary">Tampilkan</button></div></div></form>
<section class="panel"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Waktu / Status</th><th>Invoice / Pekerja</th><th>Pengangkut / WA</th><th>Berat</th><th>Tarif/kg</th><th>Biaya Angkut</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->recorded_at->format('d/m/Y H:i') }}<div>{{ $log->action === 'shipped' ? 'Dikirim' : 'Dibatalkan' }}</div></td><td><a href="{{ route('harvest-sales.show', $log->sale->id) }}">{{ $log->sale->invoice_number }}</a><div>{{ $log->sale->harvest->worker->name }}</div></td><td>{{ $log->transporter_name ?? 'Belum diisi' }}<div>{{ $log->transporter_phone ?? '-' }}</div>@can('menu-access', ['whatsapp_sharing', 'read'])<a href="{{ route('whatsapp.shipment', $log->id) }}">Konfirmasi via WA</a>@endcan</td><td>{{ number_format((float) $log->quantity_kg, 2, ',', '.') }} kg</td><td>Rp{{ number_format($log->shipping_rate, 0, ',', '.') }}</td><td>Rp{{ number_format($log->amount, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="6">Belum ada log pengiriman. Riwayat baru dicatat saat pengiriman dikonfirmasi atau dibatalkan.</td></tr>@endforelse
</tbody></table></div>@include('admin.pagination', ['paginator' => $logs])</section>
@endsection
