import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const component = readFileSync(new URL('../../resources/views/components/data-table.blade.php', import.meta.url), 'utf8');
const script = component.match(/<script data-table-hide-actions>([\s\S]*?)<\/script>/)[1];

function cell(textContent, colSpan = 1) {
    return { textContent, colSpan, hidden: false };
}

function renderTable(rows) {
    const table = { rows, querySelectorAll: () => rows[0].cells };
    const document = {
        currentScript: { previousElementSibling: { querySelector: () => table } },
    };

    runInNewContext(script, { document });
}

test('hides the action header and matching cells while preserving subsequent columns', () => {
    const headers = { cells: [cell('Nama'), cell(' Aksi '), cell('Status')] };
    const data = { cells: [cell('Bahasa Indonesia'), cell('Ubah'), cell('Aktif')] };

    renderTable([headers, data]);

    assert.deepEqual(headers.cells.map(item => item.hidden), [false, true, false]);
    assert.deepEqual(data.cells.map(item => item.hidden), [false, true, false]);
    assert.equal(data.cells[0].textContent, 'Bahasa Indonesia');
    assert.equal(data.cells[2].textContent, 'Aktif');
});

test('adjusts empty and summary rows to span the visible columns', () => {
    const headers = { cells: [cell('No'), cell('Nama'), cell('Aksi')] };
    const empty = { cells: [cell('Belum ada data', 3)] };
    const summary = { cells: [cell('Total', 3)] };

    renderTable([headers, empty, summary]);

    assert.equal(empty.cells[0].colSpan, 2);
    assert.equal(empty.cells[0].hidden, false);
    assert.equal(summary.cells[0].colSpan, 2);
});

test('finds the action cell after merged data columns', () => {
    const headers = { cells: [cell('No'), cell('Nama'), cell('Aksi'), cell('Status')] };
    const data = { cells: [cell('Data gabungan', 2), cell('Hapus'), cell('Aktif')] };

    renderTable([headers, data]);

    assert.equal(data.cells[0].colSpan, 2);
    assert.deepEqual(data.cells.map(item => item.hidden), [false, true, false]);
});

test('leaves a table without an action header unchanged', () => {
    const headers = { cells: [cell('Nama'), cell('Status')] };
    const empty = { cells: [cell('Belum ada data', 2)] };

    renderTable([headers, empty]);

    assert.deepEqual(headers.cells.map(item => item.hidden), [false, false]);
    assert.equal(empty.cells[0].colSpan, 2);
    assert.equal(empty.cells[0].hidden, false);
});
