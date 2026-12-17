document.querySelectorAll('form[data-revision-upload]').forEach(form => {
    const button = form.querySelector('button[type="submit"]');
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.className = 'text-sm font-medium text-slate-800';
    button.before(status);
    let uploading = false;

    function reset() {
        uploading = false;
        button.disabled = false;
    }

    window.addEventListener('pageshow', event => {
        if (event.persisted && uploading) {
            reset();
            status.textContent = '';
        }
    });

    form.addEventListener('submit', async event => {
        if (uploading) {
            event.preventDefault();
            return;
        }
        const inputs = [...form.querySelectorAll('input[type="file"]:enabled')];
        const selected = inputs.filter(input => input.files.length);
        if (!selected.length || event.defaultPrevented) return;

        event.preventDefault();
        uploading = true;
        button.disabled = true;
        inputs.forEach(input => { input.disabled = true; });
        const paths = [];
        try {
            for (const input of selected) {
                const file = input.files[0];
                const max = /file_rapor\]?$/.test(input.name) ? 2 : 1;
                if (file.size > max * 1024 * 1024) {
                    throw new Error(`${file.name} melebihi batas ${max} MB.`);
                }
                status.textContent = `Mengunggah dokumen ${paths.length + 1} dari ${selected.length}…`;
                const data = new FormData();
                data.append('file', file);
                const response = await fetch(form.dataset.revisionUpload, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                    body: data,
                });
                const result = await response.json().catch(() => ({}));
                if ([401, 419].includes(response.status)) throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
                if (response.status === 429) throw new Error('Terlalu banyak unggahan. Tunggu sebentar lalu coba lagi.');
                if (!response.ok || !result.success || !result.path) {
                    throw new Error(result.errors?.file?.[0] || `Gagal mengunggah ${file.name}. Silakan coba lagi.`);
                }
                const name = input.name.replace(/^([a-z_]+)/, 'revision_files[$1]');
                paths.push([name, result.path]);
            }
            inputs.forEach(input => { input.disabled = false; });
            if (!form.reportValidity()) {
                status.textContent = 'Periksa kembali data yang wajib diisi.';
                reset();
                return;
            }
            inputs.forEach(input => { input.disabled = true; });
            status.textContent = 'Mengirim perbaikan ke Dinas…';
            form.addEventListener('formdata', ({ formData }) => {
                for (const [name, path] of paths) formData.append(name, path);
            }, { once: true });
            form.submit();
        } catch (error) {
            reset();
            status.textContent = 'Perbaikan belum dikirim. ' + (error instanceof TypeError
                ? 'Periksa koneksi internet lalu coba lagi.' : error.message);
        } finally {
            inputs.forEach(input => { input.disabled = false; });
        }
    });
});
