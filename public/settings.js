function initializeAccountForm(root) {
    const accountType = root.querySelector('#user_type');
    const workerField = root.querySelector('#worker-account-field');
    if (!accountType || !workerField) {
        return;
    }
    const updateWorkerField = () => {
        const isWorker = accountType.value === 'pekerja';
        workerField.hidden = !isWorker;
        workerField.querySelector('select').required = isWorker;
        workerField.querySelector('select').disabled = !isWorker;
        const supervisorField = root.querySelector('#supervisor-account-field');
        if (supervisorField) {
            const isSupervisor = accountType.value === 'pengawas';
            supervisorField.hidden = !isSupervisor;
            supervisorField.querySelector('select').required = isSupervisor;
            supervisorField.querySelector('select').disabled = !isSupervisor;
        }
    };
    accountType.addEventListener('change', updateWorkerField);
    updateWorkerField();
}
initializeAccountForm(document);

const usersTable = document.querySelector('#users-table') ? $('#users-table').DataTable({
    order: [],
    pageLength: 10,
    columnDefs: [{ targets: -1, orderable: false, searchable: false }],
    language: {
        search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pengguna',
        infoEmpty: 'Belum ada pengguna', infoFiltered: '(disaring dari _MAX_ pengguna)',
        zeroRecords: 'Pengguna tidak ditemukan', emptyTable: 'Belum ada pengguna',
        paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' },
    },
}) : null;

let isSavingAccount = false;
let modalRequest = null;
$('#user-modal').on('show.bs.modal', function (event) {
    const content = this.querySelector('.modal-content');
    const url = event.relatedTarget.dataset.url;
    content.innerHTML = '<div class="modal-header"><h2 class="modal-title h5" id="user-modal-title">Pengguna</h2><button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body text-center p-5" role="status"><span class="spinner-border text-primary" aria-hidden="true"></span><p class="mt-2">Memuat form...</p></div>';
    modalRequest = $.ajax({ url, dataType: 'html' }).done((html) => {
        content.innerHTML = html;
        if (!content.querySelector('[data-account-form]')) {
            content.textContent = 'Sesi telah berakhir. Muat ulang halaman dan masuk kembali.';
            return;
        }
        initializeAccountForm(content);
        $('#user-modal').modal('handleUpdate');
        content.querySelector('#name').focus();
    }).fail((response, status) => {
        if (status !== 'abort') {
            content.querySelector('.modal-body').textContent = response.status === 403
                ? 'Anda tidak memiliki izin untuk membuka form ini.'
                : 'Form gagal dimuat. Tutup modal lalu coba lagi.';
        }
    });
}).on('hide.bs.modal', function (event) {
    if (isSavingAccount) {
        event.preventDefault();
    } else if (modalRequest) {
        modalRequest.abort();
    }
});

$(document).on('submit', '[data-account-form]', function (event) {
    event.preventDefault();
    if (isSavingAccount) {
        return;
    }
    const form = this;
    const errors = form.querySelector('[data-form-errors]');
    const spinner = form.querySelector('[data-save-spinner]');
    const label = form.querySelector('[data-save-label]');
    const payload = $(form).serialize();
    const buttons = form.querySelectorAll('button');
    isSavingAccount = true;
    form.setAttribute('aria-busy', 'true');
    errors.hidden = true;
    spinner.hidden = false;
    label.textContent = 'Menyimpan...';
    buttons.forEach((button) => { button.disabled = true; });

    $.ajax({ url: form.action, method: 'POST', data: payload, dataType: 'json', headers: { Accept: 'application/json' } })
        .done((response) => {
            const row = $('<tbody>').html(response.row).find('tr')[0];
            const existing = usersTable.row('#user-' + response.id);
            if (existing.any()) {
                existing.remove();
            }
            usersTable.row.add(row).draw(false);
            isSavingAccount = false;
            $('#user-modal').one('hidden.bs.modal', () => {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, confirmButtonText: 'OK', buttonsStyling: false, customClass: { confirmButton: 'btn btn-primary' } });
            }).modal('hide');
        })
        .fail((response) => {
            const messages = response.status === 422
                ? Object.values(response.responseJSON.errors).flat()
                : [response.status === 403 ? 'Anda tidak memiliki izin untuk menyimpan pengguna ini.'
                    : response.status === 419 ? 'Sesi telah berakhir. Muat ulang halaman dan masuk kembali.'
                        : 'Gagal menyimpan pengguna. Silakan coba lagi.'];
            errors.replaceChildren();
            const list = document.createElement('ul');
            list.className = 'mb-0';
            messages.forEach((message) => {
                const item = document.createElement('li');
                item.textContent = message;
                list.append(item);
            });
            errors.append(list);
            errors.hidden = false;
            errors.focus();
        })
        .always(() => {
            isSavingAccount = false;
            form.removeAttribute('aria-busy');
            spinner.hidden = true;
            label.textContent = 'Simpan Pengguna';
            buttons.forEach((button) => { button.disabled = false; });
        });
});

$('#delete-user-modal').on('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.querySelector('#delete-user-form').action = button.dataset.action;
    document.querySelector('#delete-user-name').textContent = button.dataset.name;
});
