$(document).on('input', '#harvested_on', function () {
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
        harvestAttachmentUrl = URL.createObjectURL(file);
        const viewer = document.createElement(button.dataset.mime === 'application/pdf' ? 'iframe' : 'img');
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
