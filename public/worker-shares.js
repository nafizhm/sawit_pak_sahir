document.querySelector('[data-reissue-preview]')?.addEventListener('click', async function () {
    const form = this.form;
    const output = form.querySelector('[data-reissue-output]');
    const token = form.querySelector('[name="preview_token"]');
    const save = form.querySelector('[data-reissue-save]');
    token.value = '';
    save.disabled = true;
    this.disabled = true;
    output.textContent = 'Menghitung simulasi revisi...';
    try {
        const response = await fetch(form.dataset.previewUrl, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value } });
        if (response.redirected) { throw new Error('Sesi berakhir. Muat ulang halaman.'); }
        const result = await response.json();
        if (!response.ok) { throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : 'Simulasi gagal.'); }
        const rupiah = value => 'Rp' + new Intl.NumberFormat('id-ID').format(value);
        output.textContent = 'Hak pekerja: ' + rupiah(result.worker_share) + '. Pupuk: ' + rupiah(result.fertilizer_deduction) + '. Kasbon: ' + rupiah(result.cash_advance_deduction) + '. Bersih pekerja: ' + rupiah(result.net_payable) + '. Pemilik sebelum pupuk: ' + rupiah(result.owner_share) + '.';
        token.value = result.preview_token;
        save.disabled = false;
    } catch (error) { output.textContent = error.message; }
    finally { this.disabled = false; }
});
document.querySelector('[data-reissue-form]')?.addEventListener('submit', function (event) {
    if (!this.querySelector('[name="preview_token"]').value) { event.preventDefault(); return; }
    this.querySelector('[data-reissue-save]').disabled = true;
});

const captureButton = document.querySelector('[data-slip-capture]');
const captureCloseButton = document.querySelector('[data-slip-capture-close]');
let captureScrollPosition = 0;

function closeSlipCapture() {
    if (!document.body.classList.contains('slip-capture-mode')) { return; }
    document.body.classList.remove('slip-capture-mode');
    captureButton?.setAttribute('aria-expanded', 'false');
    captureButton?.focus({ preventScroll: true });
    window.scrollTo(0, captureScrollPosition);
    if (window.location.hash === '#screenshot') {
        window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
    }
}

function openSlipCapture() {
    if (!captureButton || document.body.classList.contains('slip-capture-mode')) { return; }
    captureScrollPosition = window.scrollY;
    document.body.classList.add('slip-capture-mode');
    captureButton.setAttribute('aria-expanded', 'true');
    captureCloseButton?.focus({ preventScroll: true });
    window.scrollTo(0, 0);
}

captureButton?.addEventListener('click', openSlipCapture);

if (window.location.hash === '#screenshot') {
    openSlipCapture();
}

captureCloseButton?.addEventListener('click', closeSlipCapture);
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') { closeSlipCapture(); }
});
