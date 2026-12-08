<section class="panel" aria-label="Daftar {{ $title }}"><div class="table-responsive">
    <table id="master-table" class="table table-striped table-hover w-100">
        <thead><tr><th class="master-number">No.</th><th>{{ match ($master) { 'penugasan' => 'Pekerja', 'lahan' => 'Nama Lokasi', default => 'Nama' } }}</th>@if($master === 'penugasan')<th>Pengawas</th>@endif @if($master !== 'lahan')<th>Informasi</th>@endif<th>Status</th><th class="master-actions">Aksi</th></tr></thead>
        <tbody>@foreach($records as $record)
            <tr>
                <td class="master-number">{{ $loop->iteration }}</td>
                <td>{{ $master === 'penugasan' ? $record->worker->name : $record->name }}</td>
                @if($master === 'penugasan')<td>{{ $record->supervisor?->name ?? 'Belum dipilih' }}</td>@endif
                @if($master !== 'lahan')
                <td>
                    @switch($master)
                        @case('bidang'){{ $record->estate->name }}<div class="text-muted small">{{ number_format((float) $record->area, 2, ',', '.') }} ha · Tahun tanam {{ $record->planting_year }}</div>@break
                        @case('penugasan'){{ $record->plot->estate->name }} / {{ $record->plot->name }}<div class="text-muted small">{{ $record->starts_on->format('d/m/Y') }} - {{ $record->ends_on?->format('d/m/Y') ?? 'tanpa tanggal selesai' }}</div>@break
                        @default {{ $record->phone }} @if($master === 'pekerja')<div class="text-muted small">{{ $record->address }}</div>@endif
                    @endswitch
                </td>
                @endif
                @php($status = $master === 'penugasan' ? $record->status() : ($record->active ? 'Aktif' : 'Nonaktif'))
                <td><span class="badge {{ in_array($status, ['Aktif', 'Berjalan'], true) ? 'badge-success' : 'badge-secondary' }}">{{ $status }}</span></td>
                <td class="master-actions"><div class="actions">
                    @can('menu-access', ['master_'.$master, 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('master.edit', [$master, $record->id]) }}">Edit</button>@endcan
                    @can('menu-access', ['master_'.$master, 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-master-delete="{{ route('master.destroy', [$master, $record->id]) }}" data-name="{{ $master === 'penugasan' ? $record->worker->name.' / '.$record->plot->name : $record->name }}">Hapus</button>@endcan
                </div></td>
            </tr>
        @endforeach</tbody>
    </table>
</div></section>
