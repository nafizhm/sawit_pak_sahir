const financeContent = document.querySelector('#finance-content');
const financeModal = document.querySelector('#finance-modal');
let financeSaving = false;
let financeLoading = null;
let categoryTable = null;

function initializeCategoryTable() {
    if (!document.querySelector('#categories-table')) {
        return;
    }
    categoryTable = $('#categories-table').DataTable({
        pageLength: 10, order: [], columnDefs: [{ targets: -1, orderable: false, searchable: false }],
        language: {
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ kategori',
            infoEmpty: 'Belum ada kategori', infoFiltered: '(disaring dari _MAX_ kategori)',
            emptyTable: 'Belum ada kategori', zeroRecords: 'Kategori tidak ditemukan',
            paginate: { next: 'Berikutnya', previous: 'Sebelumnya' },
        },
    });
}
initializeCategoryTable();

function initializeTransactionForm(root) {
    const type = root.querySelector('#transaction-type');
    const category = root.querySelector('#transaction-category');
    const amount = root.querySelector('#transaction-amount');
    if (!type || !category || !amount) {
        return;
    }
    const options = [...category.options].filter((option) => option.value).map((option) => option.cloneNode(true));
    const categoryField = root.querySelector('#transaction-category-field');
    const plotField = root.querySelector('#transaction-plot-field');
    const plot = root.querySelector('#transaction-plot');
    const filterCategories = () => {
        const selected = category.value;
        const available = options.filter((option) => option.dataset.type === type.value);
        category.replaceChildren(new Option('Pilih kategori', ''), ...available.map((option) => option.cloneNode(true)));
        category.value = available.some((option) => option.value === selected) ? selected : '';
        categoryField.hidden = !type.value;
        category.disabled = !type.value;
        root.querySelector('[data-category-empty]').hidden = !type.value || available.length > 0;
        if (plotField && plot) {
            plotField.hidden = type.value !== 'expense';
            plot.disabled = type.value !== 'expense';
        }
    };
    type.addEventListener('change', filterCategories);
    filterCategories();
    amount.addEventListener('input', () => {
        const digitsBeforeCursor = amount.value.slice(0, amount.selectionStart).replace(/[^0-9]/g, '').length;
        const digits = amount.value.replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
        amount.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        let cursor = 0;
        let seenDigits = 0;
        while (cursor < amount.value.length && seenDigits < digitsBeforeCursor) {
            if (/[0-9]/.test(amount.value[cursor])) {
                seenDigits++;
            }
            cursor++;
        }
        amount.setSelectionRange(cursor, cursor);
    });
}

async function financeRequest(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            ...options.headers,
        },
    });
    if (response.redirected) {
        throw new Error('Sesi telah berakhir. Muat ulang halaman dan masuk kembali.');
    }
    const data = await response.json();
    if (!response.ok) {
        const message = data.errors ? Object.values(data.errors).flat().join('\n')
            : response.status === 403 ? 'Anda tidak memiliki izin untuk tindakan ini.'
                : response.status === 419 ? 'Sesi telah berakhir. Muat ulang halaman.' : 'Proses gagal. Silakan coba lagi.';
        throw new Error(message);
    }
    return data;
}

async function refreshFinanceContent() {
    const response = await fetch(financeContent.dataset.refreshUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (!response.ok || response.redirected) {
        throw new Error('Data tersimpan, tetapi daftar gagal dimuat ulang. Silakan muat ulang halaman.');
    }
    const html = await response.text();
    if (categoryTable) {
        categoryTable.destroy();
        categoryTable = null;
    }
    financeContent.innerHTML = html;
    initializeCategoryTable();
}

async function showFinanceSuccess(message) {
    try {
        await refreshFinanceContent();
        await Swal.fire({ icon: 'success', title: 'Berhasil', text: message, confirmButtonText: 'OK' });
    } catch (error) {
        await Swal.fire({ icon: 'warning', title: 'Perubahan sudah disimpan', text: error.message, confirmButtonText: 'Muat Ulang' });
        window.location.reload();
    }
}

$('#finance-modal').on('show.bs.modal', async function (event) {
    const content = this.querySelector('.modal-content');
    content.innerHTML = '<div class="modal-header"><h2 class="modal-title h5" id="finance-modal-title">Memuat Form</h2><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body text-center p-4" role="status"><span class="spinner-border text-primary" aria-hidden="true"></span><p class="mt-2">Memuat...</p></div>';
    financeLoading = new AbortController();
    try {
        const response = await fetch(event.relatedTarget.dataset.url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: financeLoading.signal,
        });
        if (!response.ok || response.redirected) {
            throw new Error('Form tidak dapat dibuka. Periksa izin akun atau muat ulang halaman.');
        }
        content.innerHTML = await response.text();
        initializeTransactionForm(content);
        $('#finance-modal').modal('handleUpdate');
        content.querySelector('input:not([type="hidden"]), select')?.focus();
    } catch (error) {
        if (error.name !== 'AbortError') {
            content.querySelector('.modal-body').textContent = error.message;
        }
    }
}).on('hide.bs.modal', function (event) {
    if (financeSaving) {
        event.preventDefault();
    } else {
        financeLoading?.abort();
    }
});

$(document).on('submit', '[data-finance-form]', async function (event) {
    event.preventDefault();
    if (financeSaving) {
        return;
    }
    const form = this;
    const errorBox = form.querySelector('[data-finance-errors]');
    const buttons = form.querySelectorAll('button');
    const spinner = form.querySelector('[data-save-spinner]');
    const label = form.querySelector('[data-save-label]');
    const body = new FormData(form);
    const amount = form.querySelector('#transaction-amount');
    if (amount) {
        body.set('amount', amount.value.replace(/\./g, ''));
    }
    financeSaving = true;
    form.setAttribute('aria-busy', 'true');
    errorBox.hidden = true;
    spinner.hidden = false;
    label.textContent = 'Menyimpan...';
    buttons.forEach((button) => { button.disabled = true; });
    try {
        const data = await financeRequest(form.action, { method: 'POST', body });
        financeSaving = false;
        $('#finance-modal').one('hidden.bs.modal', () => showFinanceSuccess(data.message)).modal('hide');
    } catch (error) {
        errorBox.textContent = error.message;
        errorBox.style.whiteSpace = 'pre-line';
        errorBox.hidden = false;
        errorBox.focus();
    } finally {
        financeSaving = false;
        form.removeAttribute('aria-busy');
        spinner.hidden = true;
        label.textContent = 'Simpan';
        buttons.forEach((button) => { button.disabled = false; });
    }
});

let attachmentUrl = null;
let attachmentRequest = null;
$('#attachment-modal').on('show.bs.modal', async function (event) {
    const preview = this.querySelector('[data-attachment-preview]');
    preview.textContent = 'Memuat lampiran...';
    attachmentRequest = new AbortController();
    const button = event.relatedTarget;
    try {
        const response = await fetch(button.dataset.url, { signal: attachmentRequest.signal });
        if (!response.ok) {
            throw new Error(`Lampiran gagal dimuat (HTTP ${response.status}). Periksa izin akun atau muat ulang halaman.`);
        }
        const file = await response.blob();
        const mimeType = file.type && file.type !== 'application/octet-stream' ? file.type : button.dataset.mime;
        if (mimeType !== 'application/pdf' && !mimeType?.startsWith('image/')) {
            throw new Error('Format lampiran tidak dikenali. Unggah ulang file sebagai JPG, PNG, WebP, atau PDF.');
        }
        attachmentUrl = URL.createObjectURL(file);
        const viewer = document.createElement(mimeType === 'application/pdf' ? 'iframe' : 'img');
        viewer.src = attachmentUrl;
        viewer.className = 'finance-attachment-preview';
        if (viewer.tagName === 'IFRAME') {
            viewer.title = 'Lampiran PDF';
        } else {
            viewer.alt = 'Lampiran transaksi';
        }
        const openLink = document.createElement('a');
        openLink.href = button.dataset.url;
        openLink.target = '_blank';
        openLink.rel = 'noopener';
        openLink.className = 'btn btn-outline-primary mt-2';
        openLink.textContent = 'Buka Lampiran';
        preview.replaceChildren(viewer, openLink);
    } catch (error) {
        if (error.name !== 'AbortError') {
            preview.textContent = error.message;
        }
    }
}).on('hidden.bs.modal', function () {
    attachmentRequest?.abort();
    this.querySelector('[data-attachment-preview]').replaceChildren();
    if (attachmentUrl) {
        URL.revokeObjectURL(attachmentUrl);
        attachmentUrl = null;
    }
});

$(document).on('click', '[data-finance-delete]', async function () {
    const button = this;
    const result = await Swal.fire({
        icon: 'warning', title: 'Hapus Data?', text: button.dataset.name,
        showCancelButton: true, confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal',
        backdrop: true, showLoaderOnConfirm: true, allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            try {
                return await financeRequest(button.dataset.financeDelete, { method: 'DELETE' });
            } catch (error) {
                Swal.showValidationMessage('Data tidak dapat dihapus.');
                Swal.getValidationMessage().textContent = error.message;
            }
        },
    });
    if (result.isConfirmed && result.value) {
        await showFinanceSuccess(result.value.message);
    }
});
