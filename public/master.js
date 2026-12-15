const masterContent = document.querySelector('#master-content');
const masterModal = document.querySelector('#master-modal');
let masterTable = null;
let masterSaving = false;
let masterLoading = null;

function initializeMasterTable() {
    if (!document.querySelector('#master-table')) {
        return;
    }
    masterTable = $('#master-table').DataTable({
        order: [], pageLength: 10, autoWidth: false,
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, width: '1%', className: 'master-number' },
            { targets: -1, orderable: false, searchable: false, width: '1%', className: 'master-actions' },
        ],
        drawCallback: function () {
            const api = this.api();
            const start = api.page.info().start;
            api.column(0, { page: 'current' }).nodes().each((cell, index) => {
                cell.textContent = start + index + 1;
            });
        },
        language: {
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Belum ada data', infoFiltered: '(disaring dari _MAX_ data)',
            emptyTable: 'Belum ada data', zeroRecords: 'Data tidak ditemukan',
            paginate: { next: 'Berikutnya', previous: 'Sebelumnya' },
        },
    });
}
initializeMasterTable();

async function masterRequest(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    });
    if (response.redirected) {
        throw new Error('Sesi telah berakhir. Muat ulang halaman dan masuk kembali.');
    }
    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.errors ? Object.values(data.errors).flat().join('\n')
            : response.status === 403 ? 'Anda tidak memiliki izin untuk tindakan ini.'
                : response.status === 419 ? 'Sesi telah berakhir. Muat ulang halaman.' : 'Proses gagal. Silakan coba lagi.');
    }
    return data;
}

async function afterMasterSave(message) {
    if (masterContent) {
        try {
            const response = await fetch(masterContent.dataset.refreshUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok || response.redirected) {
                throw new Error('Daftar gagal diperbarui. Muat ulang halaman.');
            }
            const html = await response.text();
            const state = masterTable ? { search: masterTable.search(), page: masterTable.page(), order: masterTable.order(), length: masterTable.page.len() } : null;
            masterTable?.destroy();
            masterTable = null;
            masterContent.innerHTML = html;
            initializeMasterTable();
            if (state && masterTable) {
                masterTable.page.len(state.length).search(state.search).order(state.order).draw();
                masterTable.page(Math.min(state.page, Math.max(0, masterTable.page.info().pages - 1))).draw('page');
            }
        } catch (error) {
            await Swal.fire({ icon: 'warning', title: 'Perubahan sudah disimpan', text: error.message, confirmButtonText: 'Muat Ulang' });
            window.location.reload();
            return;
        }
    }
    await Swal.fire({ icon: 'success', title: 'Berhasil', text: message, confirmButtonText: 'OK' });
    if (!masterContent) {
        window.location.reload();
    }
}

$('#master-modal').on('show.bs.modal', async function (event) {
    const content = this.querySelector('.modal-content');
    content.innerHTML = '<div class="modal-header"><h2 class="modal-title h5" id="master-modal-title">Memuat Form</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body text-center p-5" role="status"><span class="spinner-border text-primary" aria-hidden="true"></span><p class="mt-2">Memuat...</p></div>';
    masterLoading = new AbortController();
    try {
        const response = await fetch(event.relatedTarget.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: masterLoading.signal });
        if (!response.ok || response.redirected) {
            throw new Error('Form tidak dapat dibuka. Periksa izin akun atau muat ulang halaman.');
        }
        content.innerHTML = await response.text();
        document.dispatchEvent(new CustomEvent('master:loaded', { detail: { content } }));
        $('#master-modal').modal('handleUpdate');
        content.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    } catch (error) {
        if (error.name !== 'AbortError') {
            content.querySelector('.modal-body').textContent = error.message;
        }
    }
}).on('hide.bs.modal', function (event) {
    if (masterSaving) {
        event.preventDefault();
    } else {
        masterLoading?.abort();
    }
});

$(document).on('submit', '[data-master-form]', async function (event) {
    event.preventDefault();
    if (masterSaving) {
        return;
    }
    const form = this;
    const errors = form.querySelector('[data-master-errors]');
    const spinner = form.querySelector('[data-master-spinner]');
    const label = form.querySelector('[data-master-save-label]');
    const buttons = form.querySelectorAll('button');
    const body = new FormData(form);
    form.querySelectorAll('[data-rupiah-input][name]').forEach((input) => {
        body.set(input.name, input.value.replace(/[^0-9]/g, ''));
    });
    masterSaving = true;
    form.setAttribute('aria-busy', 'true');
    errors.hidden = true;
    spinner.hidden = false;
    label.textContent = 'Menyimpan...';
    buttons.forEach((button) => { button.disabled = true; });
    try {
        const data = await masterRequest(form.action, { method: 'POST', body });
        masterSaving = false;
        $('#master-modal').one('hidden.bs.modal', () => afterMasterSave(data.message)).modal('hide');
    } catch (error) {
        errors.textContent = error.message;
        errors.style.whiteSpace = 'pre-line';
        errors.hidden = false;
        errors.focus();
    } finally {
        masterSaving = false;
        form.removeAttribute('aria-busy');
        spinner.hidden = true;
        label.textContent = 'Simpan';
        buttons.forEach((button) => { button.disabled = false; });
    }
});

$(document).on('click', '[data-master-delete]', async function () {
    const button = this;
    const result = await Swal.fire({
        icon: 'warning', title: 'Hapus Data?', text: button.dataset.name + '. Data yang dihapus tidak dapat dikembalikan.',
        showCancelButton: true, confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal',
        backdrop: true, showLoaderOnConfirm: true, allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            try {
                return await masterRequest(button.dataset.masterDelete, { method: 'DELETE' });
            } catch (error) {
                Swal.showValidationMessage('Data tidak dapat dihapus.');
                Swal.getValidationMessage().textContent = error.message;
            }
        },
    });
    if (result.isConfirmed && result.value) {
        await afterMasterSave(result.value.message);
    }
});
