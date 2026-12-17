@extends('admin.layout')
@section('title', 'Transaksi')
@section('section', 'Keuangan')
@section('content')
    <div class="page-header"><div><h1>Transaksi</h1><p class="muted">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->locale('id')->translatedFormat('F Y') }}</p></div></div>
    <form class="panel finance-month-filter mb-3" method="get" action="{{ route('finance.transactions.index') }}">
        <div><label for="finance-month">Bulan</label><select id="finance-month" required>
            @foreach(range(1, 12) as $monthNumber)
                @php($monthValue = sprintf('%04d-%02d', (int) substr($month, 0, 4), $monthNumber))
                <option value="{{ $monthNumber }}" @selected((int) substr($month, 5, 2) === $monthNumber)>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $monthValue)->locale('id')->translatedFormat('F') }}</option>
            @endforeach
        </select></div>
        <div><label for="finance-year">Tahun</label><select id="finance-year" required>
            @foreach(range((int) now()->format('Y') - 5, (int) now()->format('Y') + 1) as $year)
                <option value="{{ $year }}" @selected((int) substr($month, 0, 4) === $year)>{{ $year }}</option>
            @endforeach
        </select></div>
        <input type="hidden" name="month" value="{{ $month }}" data-finance-month>
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <button class="btn btn-primary" type="submit">Tampilkan</button>
    </form>
    <script>
        document.currentScript.previousElementSibling.addEventListener('submit', function () {
            this.querySelector('[data-finance-month]').value = this.querySelector('#finance-year').value + '-' + this.querySelector('#finance-month').value.padStart(2, '0');
        });
    </script>
    <div class="alert alert-info">Buku kas ini memuat transaksi kas yang dicatat di sini, pembayaran pembeli, dan biaya kirim terkonfirmasi. Pencairan slip, kasbon, dan pergerakan stok dicatat pada buku masing-masing dan belum seluruhnya terhubung ke saldo kas ini.</div>
    <div id="finance-content" class="finance-transactions-content" data-refresh-url="{{ route('finance.transactions.index', ['month' => $month, 'type' => $type]) }}">@include('admin.finance.transaction-list')</div>
    @can('menu-access', ['finance_transactions', 'create'])
        <button class="btn btn-primary finance-add-button" type="button" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.transactions.create', ['date' => now()->format('Y-m-d')]) }}" aria-label="Tambah Transaksi" title="Tambah Transaksi"><i class="fas fa-plus" aria-hidden="true"></i></button>
    @endcan
    @include('admin.finance.dialog')
    <div class="modal fade" id="attachment-modal" tabindex="-1" aria-labelledby="attachment-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5" id="attachment-modal-title">Lampiran Transaksi</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body" data-attachment-preview></div>
        </div></div>
    </div>
    @include('admin.finance.assets', ['usesDataTable' => false])
@endsection
@push('styles')
    <style>
        a.finance-total-filter { display: block; color: inherit; text-decoration: none; }
        a.finance-total-filter:hover, a.finance-total-filter:focus-visible { border-color: var(--green); background: var(--pale); }
        a.finance-total-filter[aria-current="true"] { border: 2px solid var(--green); background: var(--pale); }
        .finance-total-filter small { display: block; margin-top: .35rem; color: var(--muted); font-size: .7rem; }
    </style>
@endpush
