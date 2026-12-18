const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

test('outgoing submission shows validation errors and retries without another draft or upload', async () => {
    const view = fs.readFileSync(path.join(__dirname, '../../resources/views/mutasi/keluar/create.blade.php'), 'utf8');
    const start = view.indexOf('let isSubmitting = false;');
    const script = view.slice(start, view.indexOf('</script>', start))
        .replace("{{ route('mutasi.keluar.draft.save') }}", '/draft');
    const requests = [];
    const replies = [
        Response.json({ success: true, id_mutasi: 'MK1' }),
        Response.json({ errors: { nisn: ['NISN tidak valid'] } }, { status: 422 }),
        Response.json({ success: true, redirect: '/mutasi-keluar' }),
    ];
    const input = {
        name: 'file_rapor', files: [{}], required: true,
        set value(value) { if (value === '') this.files = []; },
    };
    let draft;
    const form = {
        action: '/mutasi-keluar', elements: { _token: { value: 'token' } },
        reportValidity: () => !input.required || input.files.length > 0,
        querySelectorAll: () => [input], querySelector: () => draft,
        appendChild: element => { draft = element; },
    };
    const elements = {
        formMutasiKeluar: form, btnSubmitKeluar: {}, submissionErrorKeluar: { focus() {} },
        loadingModal: { querySelector: () => ({}), classList: { add() {}, remove() {} } },
    };
    const context = {
        document: { getElementById: id => elements[id], querySelector: () => ({}), createElement: () => ({}) },
        window: { location: { href: '/create' }, setTimeout, clearTimeout, uploadMutasiFile: async () => 'temp_uploads/rapor.pdf' },
        console: { error() {} }, AbortController,
        FormData: class {
            constructor() {
                const body = new FormData();
                if (draft) body.set('draft_id', draft.value);
                return body;
            }
        },
        fetch: async (url, options) => {
            requests.push([url, options.body.get('draft_id'), options.body.get('file_rapor')]);
            return replies.shift();
        },
    };
    const send = vm.runInNewContext(script + '\nshowSubmittingModal', context);
    await send();
    assert.equal(context.window.location.href, '/create');
    assert.equal(elements.submissionErrorKeluar.hidden, false);
    assert.equal(elements.submissionErrorKeluar.textContent, 'NISN tidak valid');
    assert.equal(elements.btnSubmitKeluar.disabled, false);
    await send();
    assert.equal(context.window.location.href, '/mutasi-keluar');
    assert.deepEqual(requests, [
        ['/draft', null, 'temp_uploads/rapor.pdf'],
        ['/mutasi-keluar', 'MK1', null],
        ['/mutasi-keluar', 'MK1', null],
    ]);
});
