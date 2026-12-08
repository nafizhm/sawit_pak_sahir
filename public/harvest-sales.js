$(document).on('input change', '#sale-quantity, #sale-price, #sale-harvest', function () {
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

$(document).on('click', '[data-sale-shipping]', async function () {
    const button = this;
    const isShipped = button.dataset.shipped === '1';
    const result = await Swal.fire({
        icon: 'question', title: isShipped ? 'Batalkan Status Pengiriman?' : 'Konfirmasi Sudah Dikirim?',
        text: button.dataset.invoice, showCancelButton: true, confirmButtonText: 'Ya, Konfirmasi', cancelButtonText: 'Batal',
        showLoaderOnConfirm: true, allowOutsideClick: () => !Swal.isLoading(),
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
