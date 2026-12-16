$(document).on('input change', '#sale-quantity, #sale-price, #sale-harvest', function (event) {
    if (this.id === 'sale-price' && event.originalEvent) {
        this.form.querySelector('#sale-reference-price').checked = false;
    }
    const form = this.form;
    const quantity = form.querySelector('#sale-quantity');
    const price = form.querySelector('#sale-price').value.replace(/\./g, '');
    if (!/^\d+(\.\d{0,2})?$/.test(quantity.value) || !/^\d+$/.test(price)) {
        form.querySelector('[data-sale-total]').textContent = 'Rp 0';
        return;
    }
    const parts = quantity.value.split('.');
    const hundredths = BigInt(parts[0]) * 100n + BigInt((parts[1] ?? '').padEnd(2, '0'));
    const total = (hundredths * BigInt(price) + 50n) / 100n;
    form.querySelector('[data-sale-total]').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
});

$(document).on('change', '#sale-buyer-id, #sale-date, #sale-reference-price', function () {
    const form = this.form;
    const buyer = form.querySelector('#sale-buyer-id').selectedOptions[0];
    if (!buyer?.value) {
        return;
    }
    if (this.id === 'sale-buyer-id') {
        form.querySelector('#sale-buyer').value = buyer.dataset.name;
        form.querySelector('#sale-phone').value = buyer.dataset.phone;
    }
    if (form.querySelector('#sale-reference-price').checked) {
        const date = form.querySelector('#sale-date').value;
        const price = JSON.parse(buyer.dataset.prices).find((item) => item.date <= date);
        form.querySelector('#sale-price').value = price ? new Intl.NumberFormat('id-ID').format(price.price) : '';
        $(form.querySelector('#sale-price')).trigger('change');
    }
});

$(document).on('click', '[data-sale-shipping]', async function () {
    const button = this;
    const isShipped = button.dataset.shipped === '1';
    const result = await Swal.fire({
        icon: 'question', title: isShipped ? 'Batalkan Status Pengiriman?' : 'Konfirmasi Sudah Dikirim?',
        text: button.dataset.invoice, showCancelButton: true, confirmButtonText: 'Ya, Konfirmasi', cancelButtonText: 'Batal',
        backdrop: true, showLoaderOnConfirm: true, allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            try {
                return await masterRequest(button.dataset.saleShipping, { method: 'PATCH', body: new URLSearchParams({ is_shipped: isShipped ? '0' : '1' }) });
            } catch (error) {
                Swal.showValidationMessage('Status tidak dapat diperbarui.');
                Swal.getValidationMessage().textContent = error.message;
            }
        },
    });
    if (result.isConfirmed && result.value) {
        await afterMasterSave(result.value.message);
    }
});

let saleAttachmentUrl = null;
let saleAttachmentRequest = null;
$('#sale-attachment-modal').on('show.bs.modal', async function (event) {
    const preview = this.querySelector('[data-sale-attachment-preview]');
    preview.textContent = 'Memuat lampiran...';
    saleAttachmentRequest = new AbortController();
    const button = event.relatedTarget;
    try {
        const response = await fetch(button.dataset.url, { signal: saleAttachmentRequest.signal });
        if (!response.ok) {
            throw new Error(`Lampiran gagal dimuat (HTTP ${response.status}). Periksa izin akun atau muat ulang halaman.`);
        }
        const file = await response.blob();
        const mimeType = file.type && file.type !== 'application/octet-stream' ? file.type : button.dataset.mime;
        if (mimeType !== 'application/pdf' && !mimeType?.startsWith('image/')) {
            throw new Error('Format lampiran tidak dikenali. Unggah ulang file sebagai JPG, PNG, WebP, atau PDF.');
        }
        saleAttachmentUrl = URL.createObjectURL(file);
        const viewer = document.createElement(mimeType === 'application/pdf' ? 'iframe' : 'img');
        viewer.src = saleAttachmentUrl;
        viewer.className = 'finance-attachment-preview';
        viewer.setAttribute(viewer.tagName === 'IFRAME' ? 'title' : 'alt', 'Lampiran penjualan');
        if (viewer.tagName === 'IMG') {
            viewer.addEventListener('error', () => {
                preview.textContent = 'Server mengirim data, tetapi browser tidak dapat membaca gambar. Periksa log aplikasi untuk detail file.';
            }, { once: true });
        }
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
    saleAttachmentRequest?.abort();
    this.querySelector('[data-sale-attachment-preview]').replaceChildren();
    if (saleAttachmentUrl) {
        URL.revokeObjectURL(saleAttachmentUrl);
        saleAttachmentUrl = null;
    }
});
