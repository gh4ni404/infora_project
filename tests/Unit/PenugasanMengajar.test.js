import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const page = readFileSync(new URL('../../resources/views/rombel/penugasan-mengajar/index.blade.php', import.meta.url), 'utf8');
const script = page.match(/<script>([\s\S]*?)<\/script>/)[1]
    .replace(/window.hasValidationErrors = .*;/, 'window.hasValidationErrors = false;')
    .replace(/window.errorMethod = .*;/, 'window.errorMethod = undefined;');

function field(initialValue = '', options = []) {
    let value = String(initialValue);
    const listeners = new Map();

    return {
        options,
        get value() { return value; },
        set value(nextValue) { value = String(nextValue); },
        get selectedOptions() { return options.filter(option => option.value === value); },
        addEventListener(type, listener) { listeners.set(type, listener); },
        dispatchEvent(event) { listeners.get(event.type)?.(event); },
    };
}

function renderPage(restoredValues = {}) {
    const elements = new Map();
    let populateEdit;

    for (const prefix of ['create', 'edit']) {
        const values = restoredValues[prefix] || {};
        const selects = {
            tahun_ajaran_id: [{ value: '2026', dataset: {} }],
            semester_id: [{ value: '101', dataset: { tahun: '2026', mulai: '2026-07-01', selesai: '2026-12-31', aktif: '1' } }],
            kelas_id: [{ value: '10', dataset: { tahun: '2026' } }],
            mapel_id: [
                { value: '', dataset: {} },
                { value: '1', dataset: { bebanJam: '6' } },
                { value: '2', dataset: { bebanJam: '4' } },
            ],
        };

        for (const [name, options] of Object.entries(selects)) {
            const initialValue = values[name] ?? (name === 'tahun_ajaran_id' ? '2026' : '');
            elements.set(`${prefix}_${name}`, field(initialValue, options));
        }
        for (const name of ['jp_per_minggu', 'gtk_id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'lock_version', 'penugasan_id', 'is_active']) {
            elements.set(`${prefix}_${name}`, field(values[name] ?? ''));
        }
    }

    elements.set('import_tahun_ajaran_id', field(restoredValues.import?.tahun_ajaran_id ?? '2026', [
        { value: '2026', dataset: {} }, { value: '2027', dataset: {} },
    ]));
    elements.set('import_semester_id', field(restoredValues.import?.semester_id ?? '', [
        { value: '', dataset: {} },
        { value: '101', dataset: { tahun: '2026', aktif: '1' } },
        { value: '102', dataset: { tahun: '2026', aktif: '0' } },
        { value: '201', dataset: { tahun: '2027', aktif: '1' } },
    ]));

    const document = {
        getElementById: id => elements.get(id),
        addEventListener(type, listener) {
            if (type === 'DOMContentLoaded') {
                listener();
            }
        },
    };
    const InforaModals = {
        setup() {},
        bindOpenButton() {},
        bindEditButtons(selector, modalId, callback) { populateEdit = callback; },
        bindDeleteButtons() {},
        reopenOnError() {},
    };

    runInNewContext(script, { document, InforaModals, window: {} });

    return { elements, openEdit: data => populateEdit(null, data) };
}

for (const prefix of ['create', 'edit']) {
    test(`${prefix} fills weekly JP from the selected subject and permits a manual adjustment`, () => {
        const { elements } = renderPage();
        const mapel = elements.get(`${prefix}_mapel_id`);
        const jp = elements.get(`${prefix}_jp_per_minggu`);

        assert.equal(jp.value, '');
        mapel.value = '1';
        mapel.dispatchEvent({ type: 'change' });
        assert.equal(jp.value, '6');

        jp.value = '8';
        elements.get(`${prefix}_semester_id`).dispatchEvent({ type: 'change' });
        assert.equal(jp.value, '8');
        assert.equal(elements.get(`${prefix === 'create' ? 'edit' : 'create'}_jp_per_minggu`).value, '');
    });

    test(`${prefix} refreshes weekly JP when the subject changes and clears it without a subject`, () => {
        const { elements } = renderPage({ [prefix]: { mapel_id: '1', jp_per_minggu: '8' } });
        const mapel = elements.get(`${prefix}_mapel_id`);
        const jp = elements.get(`${prefix}_jp_per_minggu`);

        mapel.value = '2';
        mapel.dispatchEvent({ type: 'change' });
        assert.equal(jp.value, '4');

        mapel.value = '';
        mapel.dispatchEvent({ type: 'change' });
        assert.equal(jp.value, '');
    });

    test(`${prefix} preserves the restored weekly JP after validation`, () => {
        const { elements } = renderPage({ [prefix]: { mapel_id: '1', jp_per_minggu: '8' } });

        assert.equal(elements.get(`${prefix}_mapel_id`).value, '1');
        assert.equal(elements.get(`${prefix}_jp_per_minggu`).value, '8');
    });
}

test('a restored subject fills an empty weekly JP input', () => {
    const { elements } = renderPage({ create: { mapel_id: '1' } });

    assert.equal(elements.get('create_jp_per_minggu').value, '6');
});

test('opening an existing assignment preserves its saved JP when the subject load differs', () => {
    const { elements, openEdit } = renderPage();

    openEdit({
        id: 5, tahun_ajaran_id: '2026', semester_id: '101', kelas_id: '10',
        gtk_id: '20', mapel_id: '1', jp_per_minggu: 8,
        tanggal_mulai: '2026-07-01', tanggal_selesai: '2026-12-31', lock_version: 1, is_active: true,
    });

    assert.equal(elements.get('edit_mapel_id').value, '1');
    assert.equal(elements.get('edit_jp_per_minggu').value, '8');
});

test('import preserves the restored semester and excludes semesters from another year', () => {
    const { elements } = renderPage({ import: { tahun_ajaran_id: '2026', semester_id: '102' } });
    const semester = elements.get('import_semester_id');

    assert.equal(semester.value, '102');
    assert.equal(semester.options.find(option => option.value === '201').disabled, true);
    assert.equal(semester.options.find(option => option.value === '201').hidden, true);
});

test('changing the import year selects its active semester without changing create or edit', () => {
    const { elements } = renderPage();
    const year = elements.get('import_tahun_ajaran_id');
    const semester = elements.get('import_semester_id');

    assert.equal(semester.value, '101');
    year.value = '2027';
    year.dispatchEvent({ type: 'change' });

    assert.equal(semester.value, '201');
    assert.equal(semester.options.find(option => option.value === '101').disabled, true);
    assert.equal(elements.get('create_semester_id').value, '101');
    assert.equal(elements.get('edit_semester_id').value, '101');
});
