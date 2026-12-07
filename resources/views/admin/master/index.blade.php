@extends('admin.layout')
@section('title', $title)
@section('section', 'Master Data')

@section('content')
    <div class="page-header">
        <h1>{{ $title }}</h1>
        <a class="button primary" href="{{ route('master.create', $master) }}">{{ $master === 'penugasan' ? 'Buat Penugasan' : 'Tambah '.$title }}</a>
    </div>

    <section class="panel list-panel" aria-label="Daftar {{ $title }}">
        <form class="search" method="get" action="{{ route('master.index', $master) }}" role="search">
            <label class="sr-only" for="q">Cari {{ $title }}</label>
            <input id="q" name="q" type="search" maxlength="100" value="{{ $search }}" placeholder="Cari {{ strtolower($title) }}">
            <button class="button secondary" type="submit">Cari</button>
            @if ($search !== '')
                <a class="button text-button" href="{{ route('master.index', $master) }}">Reset</a>
            @endif
        </form>

        <ul class="record-list">
            @forelse ($records as $record)
                <li>
                    <div class="record-summary">
                        <div>
                            <a class="record-name" href="{{ route('master.show', [$master, $record->id]) }}">
                                {{ $master === 'penugasan' ? $record->worker->name : $record->name }}
                            </a>
                            <p class="muted">
                                @switch($master)
                                    @case('lahan') {{ $record->code }} · {{ $record->location }} @break
                                    @case('bidang') {{ $record->estate->name }} · {{ $record->code }} @break
                                    @case('penugasan') {{ $record->plot->estate->name }} / {{ $record->plot->name }} · {{ $record->starts_on->format('d/m/Y') }} @break
                                    @default {{ $record->phone }}
                                @endswitch
                            </p>
                        </div>
                        @php($status = $master === 'penugasan' ? $record->status() : ($record->active ? 'Aktif' : 'Nonaktif'))
                        <span class="status {{ in_array($status, ['Aktif', 'Berjalan'], true) ? 'live' : '' }}">{{ $status }}</span>
                    </div>
                    <div class="actions">
                        <a class="button text-button" href="{{ route('master.show', [$master, $record->id]) }}">Detail</a>
                        <a class="button secondary" href="{{ route('master.edit', [$master, $record->id]) }}">Edit</a>
                    </div>
                </li>
            @empty
                <li class="empty">{{ $search === '' ? 'Belum ada data.' : 'Data yang dicari tidak ditemukan.' }}</li>
            @endforelse
        </ul>
        @include('admin.pagination', ['paginator' => $records])
    </section>
@endsection
