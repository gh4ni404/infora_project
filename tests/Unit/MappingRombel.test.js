import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const page = readFileSync(new URL('../../resources/views/rombel/mapping-rombel/index.blade.php', import.meta.url), 'utf8');
const script = page.match(/<script>([\s\S]*?)<\/script>/)[1];

function element(properties = {}) {
    const listeners = new Map();
    return {
        ...properties,
        addEventListener(type, callback) { listeners.set(type, callback); },
        dispatch(type) { listeners.get(type)?.(); },
    };
}

function renderPage(students = []) {
    const rows = students.map(student => {
        const checkbox = { checked: student.checked ?? false };
        return { hidden: false, dataset: { search: student.text }, checkbox, querySelector: () => checkbox };
    });
    const table = element({ querySelectorAll: () => rows });
    const selectAll = element({ checked: false });
    const search = element({ value: '' });
    const count = {};
    const empty = { hidden: true };
    const elements = { mappingMuridTable: table, mappingSelectAll: selectAll, mappingMuridSearch: search, mappingSelectedCount: count, mappingSearchEmpty: empty };
    const document = { getElementById: id => elements[id], addEventListener: (_, callback) => callback() };

    runInNewContext(script, { document });
    return { rows, table, selectAll, search, count, empty };
}

test('existing selections initialize the count and partial select-all state', () => {
    const { count, selectAll } = renderPage([{ text: 'Ayu', checked: true }, { text: 'Budi' }]);
    assert.equal(count.textContent, 1);
    assert.equal(selectAll.checked, false);
    assert.equal(selectAll.indeterminate, true);
});

test('search matches names and identifiers without losing hidden selections', () => {
    const { rows, search, count, selectAll } = renderPage([{ text: 'Ayu 123 00123', checked: true }, { text: 'Budi 456 00456' }]);
    search.value = '  BUDI  ';
    search.dispatch('input');
    assert.deepEqual(rows.map(row => row.hidden), [true, false]);
    assert.equal(count.textContent, 1);
    assert.equal(selectAll.checked, false);

    search.value = '00123';
    search.dispatch('input');
    assert.deepEqual(rows.map(row => row.hidden), [false, true]);
    assert.equal(selectAll.checked, true);
});

test('select-all and deselect-all affect only visible search results', () => {
    const { rows, search, count, selectAll } = renderPage([{ text: 'Ayu', checked: true }, { text: 'Budi' }, { text: 'Bunga' }]);
    search.value = 'Bu';
    search.dispatch('input');
    selectAll.checked = true;
    selectAll.dispatch('change');
    assert.deepEqual(rows.map(row => row.checkbox.checked), [true, true, true]);
    assert.equal(count.textContent, 3);

    selectAll.checked = false;
    selectAll.dispatch('change');
    assert.deepEqual(rows.map(row => row.checkbox.checked), [true, false, false]);
    assert.equal(count.textContent, 1);
});

test('individual changes update count and select-all state', () => {
    const { rows, table, count, selectAll } = renderPage([{ text: 'Ayu' }, { text: 'Budi' }]);
    rows.forEach(row => { row.checkbox.checked = true; });
    table.dispatch('change');
    assert.equal(count.textContent, 2);
    assert.equal(selectAll.checked, true);
    assert.equal(selectAll.indeterminate, false);
});

test('an unmatched search displays its empty result without clearing students', () => {
    const { search, empty, count, selectAll } = renderPage([{ text: 'Ayu', checked: true }]);
    search.value = 'Tidak ditemukan';
    search.dispatch('input');
    assert.equal(empty.hidden, false);
    assert.equal(count.textContent, 1);
    assert.equal(selectAll.checked, false);

    search.value = '';
    search.dispatch('input');
    assert.equal(empty.hidden, true);
    assert.equal(selectAll.checked, true);
});

test('an empty class leaves selection unchecked and count at zero', () => {
    const { selectAll, count, search, empty } = renderPage();
    search.dispatch('input');
    assert.equal(selectAll.checked, false);
    assert.equal(selectAll.indeterminate, false);
    assert.equal(count.textContent, 0);
    assert.equal(empty.hidden, true);
});

test('the initial page without a selected class needs no table controls', () => {
    runInNewContext(script, { document: { getElementById: () => null, addEventListener: (_, callback) => callback() } });
});
