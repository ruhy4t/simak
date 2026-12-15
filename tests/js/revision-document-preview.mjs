import assert from 'node:assert/strict';
import test from 'node:test';
import { registerAlpineComponents } from '../../resources/js/alpine-components.js';

function createPreviewState() {
    const components = new Map();
    registerAlpineComponents({ data: (name, factory) => components.set(name, factory) });
    return components.get('revisionDocumentPreview')();
}

for (const [status, expected] of [[200, 'ready'], [404, 'missing'], [403, 'error'], [500, 'error']]) {
    test(`revision preview maps HTTP ${status} to ${expected}`, async (t) => {
        const preview = createPreviewState();
        const request = t.mock.method(globalThis, 'fetch', async () => new Response(null, { status }));
        await preview.check('/dokumen/lihat/test.pdf');

        assert.equal(request.mock.calls[0].arguments[1].method, 'HEAD');
        assert.equal(preview.state, expected);
        assert.equal(preview.open, false);
    });
}

test('network failures do not mark an approved file as missing', async (t) => {
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('offline'); });
    const preview = createPreviewState();
    await preview.check('/dokumen/lihat/test.pdf');
    assert.equal(preview.state, 'error');
});

test('empty paths do not trigger document requests', () => {
    const preview = createPreviewState();
    preview.$el = { dataset: { url: '' } };
    preview.init();
    assert.equal(preview.state, 'missing');
});
