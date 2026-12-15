@extends('admin.layout')
@section('title', $title)
@section('section', 'Berbagi WhatsApp')
@section('content')
<div class="page-header"><div><a href="{{ $backUrl }}">Kembali</a><h1>{{ $title }}</h1></div></div>
<section class="panel"><p>Penerima: <strong>{{ $recipient }}</strong></p><p>Nomor WhatsApp: {{ $phone ?? 'Belum diisi' }}</p><label class="mt-3" for="whatsapp-message">Pesan Siap Kirim</label><textarea class="form-control mb-3" id="whatsapp-message" rows="12" readonly>{{ $message }}</textarea>
<div class="d-flex flex-wrap" style="gap:.5rem">@if($waUrl)<a class="btn btn-success" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>@else<span class="text-danger">Lengkapi nomor penerima pada data pekerja atau pengangkut.</span>@endif<button class="btn btn-outline-secondary" type="button" data-copy-whatsapp>Salin Pesan</button>
@if($pdfUrl)<a class="btn btn-primary" href="{{ $pdfUrl }}">Unduh PDF untuk Dilampirkan</a><button class="btn btn-outline-primary" type="button" data-share-pdf data-pdf-url="{{ $pdfUrl }}" data-filename="{{ $filename }}" hidden>Siapkan PDF untuk Dibagikan</button>@endif</div>
<p class="text-muted small mt-3">Periksa penerima dan isi pesan sebelum menekan Kirim di WhatsApp. PDF tidak dilampirkan otomatis oleh tautan WhatsApp. Gunakan berbagi file pada perangkat yang mendukung, atau unduh dan lampirkan PDF secara manual.</p><p class="mt-2" data-share-status role="status" aria-live="polite"></p></section>
@endsection
@push('scripts')<script src="{{ asset('whatsapp-share.js') }}"></script>@endpush
