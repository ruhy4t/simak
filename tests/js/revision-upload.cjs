const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function revision(names, failAt = 0) {
    const inputs = names.map(name => ({
        name, disabled: false,
        files: name ? [new File([new Uint8Array(1600000)], 'rapor.pdf', { type: 'application/pdf' })] : [],
    }));
    const status = { setAttribute() {} };
    const button = { before() {} };
    const handlers = {};
    const uploads = [];
    const submissions = [];
    const form = {
        elements: { _token: { value: 'token' } },
        querySelector: () => button,
        querySelectorAll: () => inputs,
        addEventListener: (name, handler) => { handlers[name] = handler; },
        reportValidity: () => true,
        submit() {
            const formData = new FormData();
            for (const input of inputs) {
                if (!input.disabled && input.files.length) formData.append(input.name, input.files[0]);
            }
            handlers.formdata({ formData });
            submissions.push(Object.fromEntries(formData));
        },
    };
    let busy = false;
    const fetch = async (url, { body, method, headers }) => {
        assert.equal(url, '/ajax/upload-temp');
        assert.equal(method, 'POST');
        assert.equal(headers['X-CSRF-TOKEN'], 'token');
        assert.deepEqual([...body.keys()], ['file']);
        assert.equal(busy, false);
        busy = true;
        await Promise.resolve();
        uploads.push([body.get('file').size]);
        busy = false;
        return uploads.length === failAt ? new Response('Too large', { status: 413 })
            : Response.json({ success: true, path: 'temp/' + uploads.length });
    };
    const context = vm.createContext({
        document: { querySelectorAll: () => [form], createElement: () => status,
            currentScript: { dataset: { uploadUrl: '/ajax/upload-temp' } } },
        window: { addEventListener() {} }, FormData, fetch, AbortSignal,
    });
    for (const script of ['mutasi-upload.js', 'revision-upload.js']) {
        vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js', script), 'utf8'), context);
    }
    const send = async () => {
        let prevented = false;
        await handlers.submit({ preventDefault() { prevented = true; } });
        return prevented;
    };
    return { upload: context.window.uploadMutasiFile, send, uploads, submissions, inputs, status, button };
}

test('incoming revisions send one report per request and only references on submit', async () => {
    const page = revision(['siswa[7][file_rapor]', 'siswa[21][file_rapor]', 'siswa[34][file_rapor]']);
    await Promise.all([page.send(), page.send()]);
    assert.deepEqual(page.uploads, [[1600000], [1600000], [1600000]]);
    assert.deepEqual(page.submissions, [{
        'revision_files[siswa][7][file_rapor]': 'temp/1',
        'revision_files[siswa][21][file_rapor]': 'temp/2',
        'revision_files[siswa][34][file_rapor]': 'temp/3',
    }]);
});

test('outgoing revisions skip empty inputs and allow data-only corrections', async () => {
    const page = revision(['file_rapor', null]);
    await page.send();
    assert.deepEqual(page.submissions, [{ 'revision_files[file_rapor]': 'temp/1' }]);
    const textOnly = revision([]);
    assert.equal(await textOnly.send(), false);
    assert.deepEqual(textOnly.uploads, []);
});

test('failed upload keeps choices and prevents partial submission', async () => {
    const page = revision(['siswa[7][file_rapor]', 'siswa[21][file_rapor]'], 2);
    await page.send();
    assert.equal(page.submissions.length, 0);
    assert.match(page.status.textContent, /belum dikirim/);
    assert.match(page.status.textContent, /terlalu besar/);
    assert.equal(page.button.disabled, false);
    assert.ok(page.inputs.every(input => !input.disabled && input.files.length));
    await page.send();
    assert.equal(page.submissions.length, 1);
});

test('concurrent file selections queue separate requests and block oversized files', async () => {
    const page = revision([]);
    const file = new File([new Uint8Array(2097152)], 'rapor.pdf');
    await Promise.all([page.upload(file, 'token'), page.upload(file, 'token')]);
    await assert.rejects(page.upload({ size: 2097153 }, 'token'), /2 MB/);
    assert.deepEqual(page.uploads, [[2097152], [2097152]]);
});
