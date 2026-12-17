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
                const path = await window.uploadMutasiFile(file, form.elements._token.value);
                const name = input.name.replace(/^([a-z_]+)/, 'revision_files[$1]');
                paths.push([name, path]);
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
