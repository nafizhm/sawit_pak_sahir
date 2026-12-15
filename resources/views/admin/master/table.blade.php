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
                        @case('pembeli'){{ $record->type === 'pks' ? 'PKS' : 'Agen' }} / {{ $record->phone }}<div class="text-muted small">{{ $record->address }}</div>@can('menu-access', ['buyer_prices', 'read'])<a href="{{ route('buyer-prices.index', ['buyer_id' => $record->id]) }}">Riwayat harga</a>@endcan @break
                        @case('pupuk'){{ $record->type === 'fertilizer' ? 'Pupuk' : 'Pestisida' }} / {{ $record->unit }}<div class="text-muted small">Harga acuan Rp{{ number_format($record->reference_price, 0, ',', '.') }}</div>@can('menu-access', ['farm_stock', 'read'])<a href="{{ route('farm-stock.index', ['farm_input_id' => $record->id]) }}">Lihat stok</a>@endcan @break
                        @case('bidang'){{ $record->estate->name }}<div class="text-muted small">Jumlah pokok: {{ $record->plant_count === null ? 'Belum diisi' : number_format($record->plant_count, 0, ',', '.') }}</div><div class="text-muted small">Penanggung jawab ({{ \Illuminate\Support\Carbon::parse($assignmentDate)->format('d/m/Y') }}): {{ $record->assignments->pluck('worker.name')->join(', ') ?: 'Belum ditugaskan' }}</div><div class="text-muted small">{{ number_format((float) $record->area, 2, ',', '.') }} ha · Tahun tanam {{ $record->planting_year }}</div>@break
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
