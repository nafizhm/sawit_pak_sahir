<form method="post" action="{{ $item->exists ? route('master.update', [$master, $item->id]) : route('master.store', $master) }}" data-master-form>
    @csrf @if($item->exists) @method('PATCH') @endif
    <div class="modal-header"><h2 class="modal-title h5" id="master-modal-title">{{ $item->exists ? 'Edit '.$title : ($master === 'penugasan' ? 'Buat Penugasan' : 'Tambah '.$title) }}</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body">
        <div class="alert alert-danger" data-master-errors role="alert" tabindex="-1" hidden></div>
        @if($master === 'penugasan' && !$item->exists && ($options['plot_id']->isEmpty() || $options['worker_id']->isEmpty()))<div class="alert alert-warning">Siapkan bidang dan pekerja aktif sebelum membuat penugasan.</div>@endif
        @if($master === 'bidang' && $options['estate_id']->isEmpty())<div class="alert alert-warning">Tambahkan lahan aktif terlebih dahulu.</div>@endif
        <div class="data-form">@include('admin.master.fields')</div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit"><span class="spinner-border spinner-border-sm mr-1" data-master-spinner aria-hidden="true" hidden></span><span data-master-save-label>Simpan</span></button></div>
</form>
