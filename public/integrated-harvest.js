(() => {
    const form = document.querySelector('[data-integrated-form]');
    if (!form) { return; }
    const save = form.querySelector('[data-save-transaction]');
    const preview = form.querySelector('[data-run-preview]');
    const token = form.querySelector('[name="preview_token"]');
    const error = form.querySelector('[data-preview-error]');
    const output = form.querySelector('[data-preview-output]');
    let generation = 0;
    let simulationTimer;
    const schedulePreview = () => {
        clearTimeout(simulationTimer);
        simulationTimer = setTimeout(() => {
            if (form.checkValidity()) { runPreview(false); }
        }, 500);
    };
    const invalidate = () => {
        generation++;
        token.value = '';
        save.disabled = true;
        output.textContent = 'Data berubah. Tampilkan simulasi terbaru sebelum menyimpan.';
    };
    const filterAssignments = () => {
        const select = form.querySelector('#transaction-assignment');
        const worker = form.querySelector('#transaction-worker').value;
        const date = form.querySelector('#transaction-harvest-date').value;
        const options = Array.from(select.options).filter((option) => {
            if (!option.value) { return false; }
            const matches = option.dataset.worker === worker && option.dataset.start <= date && (!option.dataset.end || option.dataset.end >= date);
            option.hidden = !matches;
            option.disabled = !matches;
            return matches;
        });
        if (options.length === 1) { select.value = options[0].value; }
        else if (!options.some((option) => option.value === select.value)) { select.value = ''; }
        select.options[0].textContent = options.length ? 'Pilih blok' : 'Pilih pekerja dan tanggal dengan penugasan berlaku';
    };
    const source = () => {
        const existing = form.querySelector('#transaction-source').value === 'existing';
        const newFields = form.querySelector('[data-new-harvest]');
        const existingFields = form.querySelector('[data-existing-harvest]');
        newFields.hidden = existing;
        newFields.disabled = existing;
        existingFields.hidden = !existing;
        existingFields.disabled = !existing;
        filterAssignments();
    };
    const referencePrice = (fillBuyer = false) => {
        const buyer = form.querySelector('#transaction-buyer').selectedOptions[0];
        if (!buyer?.value) { return; }
        if (fillBuyer) {
            form.querySelector('#transaction-buyer-name').value = buyer.dataset.name;
            form.querySelector('#transaction-buyer-phone').value = buyer.dataset.phone;
        }
        if (form.querySelector('[data-use-reference]').checked) {
            const date = form.querySelector('#transaction-sale-date').value;
            const price = JSON.parse(buyer.dataset.prices).find((item) => item.date <= date);
            form.querySelector('#transaction-price').value = price?.price ?? '';
        }
    };
    form.addEventListener('input', (event) => {
        if (event.target.id === 'transaction-price') { form.querySelector('[data-use-reference]').checked = false; }
        filterAssignments();
        invalidate();
        schedulePreview();
    });
    form.addEventListener('change', (event) => {
        source();
        if (event.target.id === 'transaction-buyer') { referencePrice(true); }
        if (event.target.id === 'transaction-sale-date' || event.target.matches('[data-use-reference]')) { referencePrice(); }
        invalidate();
        schedulePreview();
    });
    form.addEventListener('reset', () => setTimeout(() => { source(); invalidate(); error.hidden = true; schedulePreview(); }, 0));
    const runPreview = async (interactive = true) => {
        clearTimeout(simulationTimer);
        if (!(interactive ? form.reportValidity() : form.checkValidity())) { return; }
        invalidate();
        const current = generation;
        preview.disabled = true;
        error.hidden = true;
        output.textContent = 'Menghitung simulasi...';
        try {
            const body = new FormData(form);
            body.delete('attachment');
            const response = await fetch(form.dataset.previewUrl, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value } });
            if (response.redirected) { throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.'); }
            const result = await response.json();
            if (!response.ok) { throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : 'Simulasi gagal. Periksa akses dan isian.'); }
            if (current !== generation) { return; }
            output.replaceChildren();
            const labels = { gross_amount: 'Penjualan kotor', shipping_amount: 'Biaya angkut', worker_share: 'Hak pekerja (50%) sebelum potongan', owner_share: 'Bagian pemilik (sebelum biaya pupuk pemilik)', fertilizer_deduction: 'Cicilan pupuk / tunggakan', cash_advance_deduction: 'Potongan kasbon', net_payable: 'Uang bersih untuk pekerja' };
            for (const [key, label] of Object.entries(labels)) {
                const line = document.createElement('p');
                line.textContent = label + ': Rp' + new Intl.NumberFormat('id-ID').format(result[key]);
                output.append(line);
            }
            for (const deduction of result.deductions) {
                const line = document.createElement('small');
                line.className = 'd-block text-muted';
                line.textContent = 'Utang #' + deduction.debt_id + ' / ' + deduction.description + ': Rp' + new Intl.NumberFormat('id-ID').format(deduction.amount);
                output.append(line);
            }
            token.value = result.preview_token;
            save.disabled = false;
        } catch (problem) {
            if (current === generation) { error.textContent = problem.message; error.hidden = false; output.textContent = 'Simulasi belum berhasil.'; }
        } finally { preview.disabled = false; }
    };
    preview.addEventListener('click', () => runPreview());
    form.addEventListener('submit', (event) => {
        if (!token.value) { event.preventDefault(); error.textContent = 'Tampilkan simulasi terbaru sebelum menyimpan.'; error.hidden = false; return; }
        save.disabled = true;
        save.textContent = 'Memproses...';
    });
    source();
    schedulePreview();
})();
