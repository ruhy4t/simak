(() => {
    const { uploadUrl } = document.currentScript.dataset;
    let queue = Promise.resolve();

    async function upload(file, token) {
        if (file.size > 2 * 1024 * 1024) throw new Error('Ukuran dokumen maksimal 2 MB.');
        const body = new FormData();
        body.append('file', file);
        const response = await fetch(uploadUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body,
        });
        if (response.status === 413) throw new Error('Dokumen terlalu besar. Perkecil ukuran file lalu coba lagi.');
        if ([401, 419].includes(response.status)) throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
        if (response.status === 429) throw new Error('Terlalu banyak unggahan. Tunggu sebentar lalu coba lagi.');
        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result.success || !result.path) {
            throw new Error(result.message || 'Dokumen gagal diunggah. Silakan coba lagi.');
        }
        return result.path;
    }

    window.uploadMutasiFile = (file, token) => {
        const pending = queue.then(() => upload(file, token));
        queue = pending.catch(() => {});
        return pending;
    };
})();
