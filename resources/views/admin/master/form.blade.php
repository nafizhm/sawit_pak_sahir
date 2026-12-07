@extends('admin.layout')
@section('title', ($item->exists ? 'Edit ' : 'Tambah ').$title)
@section('section', 'Master Data')

@section('content')
    <div class="page-header">
        <div>
            <a class="back-link" href="{{ route('master.index', $master) }}">{{ $title }}</a>
            <h1>{{ $item->exists ? 'Edit '.$title : ($master === 'penugasan' ? 'Buat Penugasan' : 'Tambah '.$title) }}</h1>
        </div>
    </div>

    @if ($master === 'penugasan' && !$item->exists && ($options['plot_id']->isEmpty() || $options['worker_id']->isEmpty()))
        <div class="flash notice">
            Siapkan <a href="{{ route('master.index', 'bidang') }}">bidang aktif</a> dan <a href="{{ route('master.index', 'pekerja') }}">pekerja aktif</a> sebelum membuat penugasan.
        </div>
    @elseif ($master === 'bidang' && $options['estate_id']->isEmpty())
        <div class="flash notice">Tambahkan <a href="{{ route('master.create', 'lahan') }}">lahan aktif</a> terlebih dahulu.</div>
    @endif

    <form class="panel data-form" method="post" action="{{ $item->exists ? route('master.update', [$master, $item->id]) : route('master.store', $master) }}">
        @csrf
        @if ($item->exists)
            @method('PATCH')
        @endif
        @php
            $labels = \App\Http\Controllers\MasterController::FIELD_LABELS;
        @endphp
        @foreach ($fields as $field)
            @php
                $type = match ($field) {
                    'starts_on', 'ends_on' => 'date',
                    'planting_year', 'area' => 'number',
                    'phone' => 'tel',
                    default => 'text',
                };
                $current = $type === 'date' ? $item->{$field}?->toDateString() : $item->{$field};
                $value = old($field, $field === 'active' ? (int) ($current ?? true) : ($current ?? ''));
                $optional = in_array($field, ['notes', 'address', 'ends_on'], true);
            @endphp
            <div class="form-field {{ $field === 'notes' ? 'full' : '' }}">
                <label for="{{ $field }}">{{ $labels[$field] }} @if($optional)<span class="muted label-note">(opsional)</span>@endif</label>
                @if ($master === 'penugasan' && $item->exists && isset($options[$field]))
                    <input id="{{ $field }}" value="{{ $options[$field][$current] }}" readonly>
                @elseif (isset($options[$field]) || $field === 'active')
                    <select id="{{ $field }}" name="{{ $field }}" required @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @if ($field !== 'active')<option value="">Pilih {{ strtolower($labels[$field]) }}</option>@endif
                        @foreach ($options[$field] ?? [1 => 'Aktif', 0 => 'Nonaktif'] as $id => $option)
                            <option value="{{ $id }}" @selected((string) $value === (string) $id)>{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif ($field === 'notes')
                    <textarea id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="2000" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>{{ $value }}</textarea>
                @else
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}"
                        @required(!$optional)
                        @if($field === 'area') min="0.01" step="0.01" @endif
                        @if($field === 'planting_year') min="1900" max="{{ now()->year }}" step="1" @endif
                        @if(in_array($type, ['text', 'tel'], true)) maxlength="{{ match ($field) { 'code' => 40, 'phone' => 24, default => 255 } }}" @endif
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @endif
                @error($field)<p class="field-error" id="{{ $field }}-error" role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="actions full">
            <button class="button primary" type="submit">Simpan</button>
            <a class="button secondary" href="{{ $item->exists ? route('master.show', [$master, $item->id]) : route('master.index', $master) }}">Batal</a>
        </div>
    </form>
@endsection
