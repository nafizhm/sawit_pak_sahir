function filterHarvestAssignments(form) {
    const worker = form.querySelector('[data-harvest-worker]');
    const select = form.querySelector('select[name="assignment_id"]');
    const date = form.querySelector('[name="harvested_on"]')?.value;
    if (!worker || !select || !date) {
        return;
    }
    const available = Array.from(select.options).filter((option) => {
        if (!option.value) {
            return false;
        }
        const matches = option.dataset.workerId === worker.value
            && option.dataset.startsOn <= date
            && (!option.dataset.endsOn || option.dataset.endsOn >= date);
        option.hidden = !matches;
        option.disabled = !matches;
        return matches;
    });
    if (available.length === 1) {
        select.value = available[0].value;
    } else if (!available.some((option) => option.value === select.value)) {
        select.value = '';
    }
    select.options[0].textContent = !worker.value ? 'Pilih pekerja terlebih dahulu'
        : available.length ? 'Pilih blok' : 'Tidak ada penugasan pada tanggal ini';
}

document.addEventListener('master:loaded', (event) => {
    const form = event.detail.content.querySelector('form');
    if (form) {
        filterHarvestAssignments(form);
    }
});

$(document).on('change', '[data-harvest-worker]', function () {
    filterHarvestAssignments(this.form);
});

$(document).on('input change', '#harvested_on', function () {
    filterHarvestAssignments(this.form);
    const preview = this.form.querySelector('[data-harvest-period]');
    if (!this.value || !this.validity.valid) {
        return;
    }
    const date = new Date(this.value + 'T00:00:00Z');
    const formatOffset = (days) => {
        const next = new Date(date);
        next.setUTCDate(next.getUTCDate() + days);
        return next.toLocaleDateString('id-ID', { timeZone: 'UTC' });
    };
    preview.textContent = 'Periode berakhir ' + formatOffset(19) + '. Jadwal berikutnya ' + formatOffset(20) + '.';
});

let harvestAttachmentUrl = null;
let harvestAttachmentRequest = null;
$('#harvest-attachment-modal').on('show.bs.modal', async function (event) {
    const preview = this.querySelector('[data-harvest-preview]');
    preview.textContent = 'Memuat lampiran...';
    harvestAttachmentRequest = new AbortController();
    const button = event.relatedTarget;
    try {
        const response = await fetch(button.dataset.url, { signal: harvestAttachmentRequest.signal });
        if (!response.ok || response.redirected) {
            throw new Error('Lampiran tidak dapat dibuka. Periksa izin akun atau muat ulang halaman.');
        }
        const file = await response.blob();
        const mimeType = file.type && file.type !== 'application/octet-stream' ? file.type : button.dataset.mime;
        if (mimeType !== 'application/pdf' && !mimeType?.startsWith('image/')) {
            throw new Error('Format lampiran tidak dikenali. Unggah ulang file sebagai JPG, PNG, WebP, atau PDF.');
        }
        harvestAttachmentUrl = URL.createObjectURL(file);
        const viewer = document.createElement(mimeType === 'application/pdf' ? 'iframe' : 'img');
        viewer.src = harvestAttachmentUrl;
        viewer.className = 'finance-attachment-preview';
        viewer.setAttribute(viewer.tagName === 'IFRAME' ? 'title' : 'alt', 'Lampiran');
        const link = document.createElement('a');
        link.href = button.dataset.url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.className = 'btn btn-outline-primary mt-2';
        link.textContent = 'Buka Lampiran';
        preview.replaceChildren(viewer, link);
    } catch (error) {
        if (error.name !== 'AbortError') {
            preview.textContent = error.message;
        }
    }
}).on('hidden.bs.modal', function () {
    harvestAttachmentRequest?.abort();
    this.querySelector('[data-harvest-preview]').replaceChildren();
    if (harvestAttachmentUrl) {
        URL.revokeObjectURL(harvestAttachmentUrl);
        harvestAttachmentUrl = null;
    }
});
