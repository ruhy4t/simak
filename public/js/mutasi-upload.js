(() => {
    const { signUrl, localUrl } = document.currentScript.dataset;

    window.uploadMutasiFile = async (file, token) => {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token };
        let body;
        if (localUrl) {
            body = new FormData();
            body.append('file', file);
        } else {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify({ filename: file.name, content_type: file.type, size: file.size });
        }

        const response = await fetch(localUrl || signUrl, { method: 'POST', headers, body });
        const result = await response.json().catch(() => ({}));
        if ([401, 419].includes(response.status)) throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
        if (response.status === 429) throw new Error('Terlalu banyak unggahan. Tunggu sebentar lalu coba lagi.');
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menyiapkan unggahan. Silakan coba lagi.');
        }
        if (localUrl && result.path) return result.path;
        if (!result.upload_url || !result.relative_path || result.method !== 'PUT') {
            throw new Error('Unggahan langsung ke B2 belum tersedia. Hubungi administrator.');
        }

        const upload = await fetch(result.upload_url, {
            method: 'PUT',
            headers: result.headers,
            credentials: 'omit',
            redirect: 'error',
            body: file,
            signal: AbortSignal.timeout(90000),
        }).catch(() => null);
        if (!upload?.ok) {
            throw new Error('Unggahan ke B2 gagal. Periksa koneksi dan coba lagi. Jika masih gagal, hubungi administrator.');
        }
        return result.relative_path;
    };
})();
