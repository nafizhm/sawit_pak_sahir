<form method="post" action="{{ $account->exists ? route('settings.users.update', $account) : route('settings.users.store') }}" data-account-form>
    @csrf
    @if($account->exists) @method('PATCH') @endif
    <div class="modal-header">
        <h2 class="modal-title h5" id="user-modal-title">{{ $account->exists ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h2>
        <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
    </div>
    <div class="modal-body">
        <div class="alert alert-danger" data-form-errors role="alert" tabindex="-1" hidden></div>
        <div class="data-form">@include('admin.settings.user-fields')</div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
        <button class="btn btn-primary" type="submit"><span class="spinner-border spinner-border-sm mr-1" data-save-spinner aria-hidden="true" hidden></span><span data-save-label>Simpan Pengguna</span></button>
    </div>
</form>
