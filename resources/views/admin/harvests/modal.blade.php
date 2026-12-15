<form method="post" action="{{ $item->exists ? route('harvests.update', $item->id) : route('harvests.store') }}" enctype="multipart/form-data" data-master-form>
    @csrf @if($item->exists) @method('PATCH') @endif
    <div class="modal-header"><h2 id="master-modal-title" class="modal-title h5">{{ $item->exists ? 'Edit Panen' : 'Tambah Panen' }}</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body harvest-form">
        <div class="alert alert-danger" data-master-errors role="alert" tabindex="-1" hidden></div>
        @if($assignments->isEmpty())<div class="alert alert-warning">Belum ada penugasan dengan pengawas aktif. Hubungi admin untuk melengkapi data penugasan.</div>@endif
        @if(!$item->exists)
            <div><label for="harvest_worker_id">Pekerja</label>
                <select id="harvest_worker_id" data-harvest-worker required>
                    <option value="">Pilih pekerja</option>
                    @foreach($assignments->pluck('worker')->unique('id')->sortBy('name') as $worker)<option value="{{ $worker->id }}">{{ $worker->name }}</option>@endforeach
                </select>
                <p class="muted small">Blok mengikuti penugasan pada tanggal panen. Jika ada beberapa blok, pilih salah satu.</p>
            </div>
        @endif
        <div><label for="assignment_id">Bidang / Pekerja</label>
            @if($item->exists)
                <input value="{{ $item->plot->estate->name }} / {{ $item->plot->name }} / {{ $item->worker->name }}" aria-label="Penugasan" readonly><input type="hidden" name="assignment_id" value="{{ $item->assignment_id }}">
            @else
                <select id="assignment_id" name="assignment_id" required><option value="">Pilih pekerja dan tanggal panen</option>@foreach($assignments as $assignment)<option value="{{ $assignment->id }}" data-worker-id="{{ $assignment->worker_id }}" data-starts-on="{{ $assignment->starts_on->toDateString() }}" data-ends-on="{{ $assignment->ends_on?->toDateString() }}">{{ $assignment->plot->estate->name }} / {{ $assignment->plot->name }} / {{ $assignment->worker->name }} &mdash; {{ $assignment->supervisor->name }} ({{ $assignment->starts_on->format('d/m/Y') }}{{ $assignment->ends_on ? ' - '.$assignment->ends_on->format('d/m/Y') : '' }})</option>@endforeach</select>
            @endif
        </div>
        <div><label for="harvested_on">Tanggal Panen / Awal Periode</label><input type="date" id="harvested_on" name="harvested_on" value="{{ $item->harvested_on->toDateString() }}" max="{{ today()->toDateString() }}" required><p class="muted small mt-1" data-harvest-period>Periode berakhir {{ $item->harvested_on->addDays(19)->format('d/m/Y') }}. Jadwal berikutnya {{ $item->harvested_on->addDays(20)->format('d/m/Y') }}.</p></div>
        <div><label for="weight_kg">Berat Panen (kg)</label><input type="number" id="weight_kg" name="weight_kg" inputmode="decimal" min="0.01" max="9999999999.99" step="0.01" value="{{ $item->weight_kg }}" placeholder="Contoh: 1250.50" required></div>
        <div><label for="bunch_count">Jumlah Tandan <span class="muted">(opsional)</span></label><input type="number" id="bunch_count" name="bunch_count" inputmode="numeric" min="1" max="10000000" step="1" value="{{ $item->bunch_count }}"></div>
        <div><label for="notes">Catatan <span class="muted">(opsional)</span></label><textarea id="notes" name="notes" rows="3" maxlength="2000">{{ $item->notes }}</textarea></div>
        <div><label for="attachment">Lampiran <span class="muted">(opsional)</span></label><input id="attachment" name="attachment" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><small class="muted">Foto panen atau dokumen JPG, PNG, WebP, PDF. Maksimal 5 MB.{{ $item->attachment_path ? ' Lampiran lama tetap tersimpan jika tidak diganti.' : '' }}</small></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit" @disabled($assignments->isEmpty())><span class="spinner-border spinner-border-sm mr-1" data-master-spinner aria-hidden="true" hidden></span><span data-master-save-label>Simpan</span></button></div>
</form>
