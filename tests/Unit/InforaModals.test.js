import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/js/infora-modals.js', import.meta.url), 'utf8');

function reopenModal({ hasErrors = true, method, originatingId } = {}) {
    const opened = [];
    const modals = new Map(['modalCreate', 'modalEdit', 'modalImport'].map(id => [id, {
        id,
        classList: { remove: () => opened.push(id) },
        querySelector: () => null,
    }]));
    const window = { hasValidationErrors: hasErrors, errorMethod: method };
    const document = {
        body: { classList: { add() {} } },
        getElementById: id => modals.get(id),
        querySelector: () => modals.get(originatingId) ?? null,
    };

    runInNewContext(script, { window, document });
    window.InforaModals.reopenOnError({ create: 'modalCreate', edit: 'modalEdit' });

    return opened;
}

test('validation reopens the originating import modal without opening create', () => {
    assert.deepEqual(reopenModal({ originatingId: 'modalImport' }), ['modalImport']);
});

test('originating modal metadata takes priority over the legacy HTTP method', () => {
    assert.deepEqual(reopenModal({ method: 'PUT', originatingId: 'modalImport' }), ['modalImport']);
});

test('validation still reopens create without originating modal metadata', () => {
    assert.deepEqual(reopenModal(), ['modalCreate']);
});

for (const method of ['PUT', 'PATCH']) {
    test(`validation still reopens edit for ${method}`, () => {
        assert.deepEqual(reopenModal({ method }), ['modalEdit']);
    });
}

test('no modal opens when validation succeeded', () => {
    assert.deepEqual(reopenModal({ hasErrors: false, originatingId: 'modalImport' }), []);
});
