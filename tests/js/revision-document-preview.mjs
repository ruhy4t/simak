import assert from 'node:assert/strict';
import test from 'node:test';
import { registerAlpineComponents } from '../../resources/js/alpine-components.js';

function createPreviewState() {
    const components = new Map();
    registerAlpineComponents({ data: (name, factory) => components.set(name, factory) });
    return components.get('revisionDocumentPreview')();
}

test('revision document preview flags missing-file responses', () => {
    const preview = createPreviewState();

    preview.inspect({ contentDocument: { body: { innerText: '404 | NOT FOUND' } } });

    assert.equal(preview.previewFailed, true);
});

test('revision document preview keeps successful documents visible', () => {
    const preview = createPreviewState();

    preview.inspect({ contentDocument: { body: { innerText: '' } } });

    assert.equal(preview.previewFailed, false);
});

test('revision document preview safely handles inaccessible frame contents', () => {
    const preview = createPreviewState();
    const frame = Object.defineProperty({}, 'contentDocument', {
        get() { throw new Error('Cross-origin document'); },
    });

    preview.inspect(frame);

    assert.equal(preview.previewFailed, false);
});
