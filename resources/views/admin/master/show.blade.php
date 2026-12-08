@extends('admin.layout')
@section('title', 'Detail '.$title)
@section('section', 'Master Data')

@section('content')
    <div class="page-header">
        <div>
            <a class="back-link" href="{{ route('master.index', $master) }}">{{ $title }}</a>
            <h1>{{ $master === 'penugasan' ? $item->worker->name : $item->name }}</h1>
        </div>
        @can('menu-access', ['master_'.$master, 'update'])
            <button class="btn btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('master.edit', [$master, $item->id]) }}">Edit</button>
        @endcan
    </div>

    <section class="panel">
        <h2>Detail {{ $title }}</h2>
        @php($labels = \App\Http\Controllers\MasterController::FIELD_LABELS)
        <dl class="details">
            @foreach (array_diff($fields, ['name']) as $field)
                <div>
                    <dt>{{ $labels[$field] }}</dt>
                    <dd>{{ match ($field) {
                        'active' => $item->active ? 'Aktif' : 'Nonaktif',
                        'estate_id' => $item->estate->name,
                        'plot_id' => $item->plot->estate->name.' / '.$item->plot->name,
                        'worker_id' => $item->worker->name,
                        'supervisor_id' => $item->supervisor?->name ?? 'Belum dipilih',
                        'starts_on', 'ends_on' => $item->{$field}?->format('d/m/Y') ?? '—',
                        'area' => number_format((float) $item->area, 2, ',', '.'),
                        default => $item->{$field} ?? '—',
                    } }}</dd>
                </div>
            @endforeach
            @if ($master === 'penugasan')
                <div><dt>Status</dt><dd>{{ $item->status() }}</dd></div>
            @endif
        </dl>
    </section>

    @if ($master === 'penugasan' && auth()->user()->can('menu-access', ['master_penugasan', 'update']) && $item->status() === 'Berjalan' && (!$item->ends_on || $item->ends_on->gt(today())))
        <details class="panel end-panel" @if($errors->has('ends_on')) open @endif>
            <summary>Akhiri Penugasan</summary>
            <form method="post" action="{{ route('assignment.end', $item->id) }}">
                @csrf
                @method('PATCH')
                <label for="ends_on">Tanggal terakhir bekerja</label>
                <input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', today()->toDateString()) }}" min="{{ $item->starts_on->toDateString() }}" max="{{ today()->toDateString() }}" required>
                @error('ends_on')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <button class="button primary" type="submit">Simpan Tanggal Selesai</button>
            </form>
        </details>
    @endif

    @if ($assignments)
        <section class="panel">
            <h2>Riwayat penugasan</h2>
            <ul class="record-list">
                @forelse ($assignments as $assignment)
                    <li>
                        <div>
                            <a class="record-name" href="{{ route('master.show', ['penugasan', $assignment->id]) }}">{{ $assignment->plot->estate->name }} / {{ $assignment->plot->name }}</a>
                            <p class="muted">{{ $assignment->starts_on->format('d/m/Y') }} – {{ $assignment->ends_on?->format('d/m/Y') ?? 'tanpa tanggal selesai' }}</p>
                        </div>
                        <span class="status {{ $assignment->status() === 'Berjalan' ? 'live' : '' }}">{{ $assignment->status() }}</span>
                    </li>
                @empty
                    <li class="empty">Pekerja ini belum memiliki penugasan.</li>
                @endforelse
            </ul>
            @include('admin.pagination', ['paginator' => $assignments])
        </section>
    @endif
    @include('admin.master.dialog')
    @include('admin.master.assets', ['usesDataTable' => false])
@endsection
