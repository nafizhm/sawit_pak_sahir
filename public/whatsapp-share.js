(() => {
    const message = document.querySelector('#whatsapp-message');
    const status = document.querySelector('[data-share-status]');
    if (!message || !status) { return; }
    document.querySelector('[data-copy-whatsapp]')?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(message.value); status.textContent = 'Pesan berhasil disalin.'; }
        catch { message.focus(); message.select(); status.textContent = 'Pesan dipilih. Gunakan perintah Salin pada perangkat.'; }
    });
    const share = document.querySelector('[data-share-pdf]');
    let prepared = null;
    if (share && navigator.share && navigator.canShare) {
        share.hidden = false;
        share.addEventListener('click', async () => {
            if (prepared) {
                try { await navigator.share({ files: [prepared], title: share.dataset.filename }); status.textContent = 'Menu berbagi selesai. Periksa pengiriman pada aplikasi yang dipilih.'; }
                catch (error) { status.textContent = error.name === 'AbortError' ? 'Berbagi dibatalkan.' : 'Berbagi file tidak tersedia. Unduh PDF lalu lampirkan secara manual.'; }
                return;
            }
            share.disabled = true;
            status.textContent = 'Menyiapkan PDF...';
            try {
                const response = await fetch(share.dataset.pdfUrl, { headers: { Accept: 'application/pdf' } });
                if (!response.ok || response.redirected || !response.headers.get('content-type')?.includes('application/pdf')) { throw new Error('PDF tidak dapat diambil. Periksa sesi dan hak akses.'); }
                const file = new File([await response.blob()], share.dataset.filename, {type: 'application/pdf'});
                if (!navigator.canShare({files:[file]})) { throw new Error('Perangkat ini tidak mendukung berbagi PDF. Gunakan unduhan manual.'); }
                prepared = file;
                share.textContent = 'Bagikan PDF';
                status.textContent = 'PDF siap. Tekan Bagikan PDF, lalu pilih WhatsApp dan penerima.';
            } catch (error) { status.textContent = error.message; }
            finally { share.disabled = false; }
        });
    }
})();
