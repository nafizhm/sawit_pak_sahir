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
