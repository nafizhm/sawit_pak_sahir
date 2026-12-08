<form method="post" action="{{ $action }}" enctype="multipart/form-data" data-finance-form>
    @csrf @if($item->exists) @method('PATCH') @endif
    <div class="modal-header"><h2 class="modal-title h5" id="finance-modal-title">{{ $title }}</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body"><div class="alert alert-danger" data-finance-errors role="alert" tabindex="-1" hidden></div><div class="data-form">@include($fields)</div></div>
    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit"><span class="spinner-border spinner-border-sm mr-1" data-save-spinner aria-hidden="true" hidden></span><span data-save-label>Simpan</span></button></div>
</form>
