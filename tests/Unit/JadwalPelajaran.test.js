import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const page = readFileSync(new URL('../../resources/views/pembelajaran/jadwal-ajar/index.blade.php', import.meta.url), 'utf8');
const script = page.match(/<script>([\s\S]*?)<\/script>/)[1]
    .replace(/window.hasValidationErrors = .*;/, 'window.hasValidationErrors = false;')
    .replace(/window.errorMethod = .*;/, 'window.errorMethod = undefined;');

function field(initialValue = '', options = []) {
    let value = String(initialValue);
    let content = '';
    const listeners = new Map();
    return {
        options, checked: false, required: false,
        get textContent() { return content; },
        set textContent(next) { content = String(next); },
        get value() { return value; },
        set value(next) { value = String(next); },
        get selectedOptions() { return options.filter(option => option.value === value); },
        addEventListener(type, callback) { listeners.set(type, callback); },
        dispatch(type) { listeners.get(type)?.(); },
    };
}

function render(values = {}, detailRows = []) {
    const elements = new Map();
    const edits = new Map();
    let deleteCallback;
    for (const prefix of ['create', 'edit']) {
        const restored = values[prefix] || {};
        elements.set(`${prefix}_penugasan_mengajar_id`, field(restored.penugasan_mengajar_id || '', [
            { value: '', dataset: {} },
            { value: '10', dataset: { mulai: '2026-07-01', selesai: '2026-12-31', ruangan: 'RUANG A', jp: '4' } },
            { value: '20', dataset: { mulai: '2027-01-01', selesai: '2027-06-30', ruangan: 'RUANG B', jp: '6' } },
            { value: '30', dataset: { mulai: '2027-01-01', selesai: '2027-06-30', ruangan: '', jp: '6' } },
        ]));
        for (const name of ['tanggal_mulai', 'tanggal_selesai', 'ruangan', 'jumlah_jp', 'hari', 'jam_mulai', 'jam_selesai', 'lock_version', 'jadwal_id', 'is_active']) {
            elements.set(`${prefix}_${name}`, field(restored[name] || ''));
        }
    }
    elements.set('change_tindakan', field('batal'));
    for (const name of ['sesi_id', 'alasan_perubahan', 'tanggal', 'gtk_id', 'jam_mulai', 'jam_selesai', 'ruangan']) {
        elements.set(`change_${name}`, field());
    }
    const classes = new Set(['hidden']);
    elements.set('replacementFields', { classList: { toggle(name, enabled) { enabled ? classes.add(name) : classes.delete(name); } } });
    for (const id of ['deleteJadwalBadge', 'deleteJadwalTitle', 'deleteJadwalMessage', 'delete_lock_version']) {
        elements.set(id, field());
    }
    const opened = [];
    const viewButtons = detailRows.map(data => {
        const button = field();
        button.dataset = { jadwal: JSON.stringify(data) };
        return button;
    });
    for (const name of ['kelas', 'mapel', 'guru', 'hari', 'waktu', 'ruangan', 'jumlah_jp', 'jp_per_minggu', 'tahun_ajaran', 'semester', 'masa_berlaku', 'status']) {
        elements.set('show_jadwal_' + name, field());
    }
    const document = { getElementById: id => elements.get(id), querySelectorAll: selector => selector === '[data-view-jadwal]' ? viewButtons : [], addEventListener(type, callback) { if (type === 'DOMContentLoaded') callback(); } };
    const InforaModals = {
        setup() {}, bindOpenButton() {}, reopenOnError() {}, open(id) { opened.push(id); },
        bindEditButtons(selector, modal, callback) { edits.set(modal, callback); },
        bindDeleteButtons(selector, modal, callback) { deleteCallback = callback; },
    };
    runInNewContext(script, { document, InforaModals, window: {} });
    return { elements, classes, opened, view: index => viewButtons[index].dispatch('click'), edit: data => edits.get('modalEditJadwal')(null, data), change: data => edits.get('modalChangeSesi')(null, data), delete: data => deleteCallback(null, { dataset: data }) };
}

test('changing an assignment fills its dates room and JP limit without replacing entered JP', () => {
    const { elements } = render({ create: { jumlah_jp: '3' } });
    const assignment = elements.get('create_penugasan_mengajar_id');
    assignment.value = '20';
    assignment.dispatch('change');
    assert.equal(elements.get('create_tanggal_mulai').value, '2027-01-01');
    assert.equal(elements.get('create_tanggal_selesai').value, '2027-06-30');
    assert.equal(elements.get('create_ruangan').value, 'RUANG B');
    assert.equal(elements.get('create_jumlah_jp').max, '6');
    assert.equal(elements.get('create_jumlah_jp').value, '3');
});

test('validation recovery preserves custom dates and takes the room from the assignment class', () => {
    const { elements } = render({ edit: { penugasan_mengajar_id: '10', tanggal_mulai: '2026-09-01', tanggal_selesai: '2026-10-31', ruangan: 'LAB IPA' } });
    assert.equal(elements.get('edit_tanggal_mulai').value, '2026-09-01');
    assert.equal(elements.get('edit_tanggal_selesai').value, '2026-10-31');
    assert.equal(elements.get('edit_tanggal_mulai').min, '2026-07-01');
    assert.equal(elements.get('edit_ruangan').value, 'RUANG A');
});

test('editing a schedule populates its identity version status and browser time fields', () => {
    const { elements, edit } = render();
    edit({ id: 3, penugasan_mengajar_id: 10, hari: 2, jumlah_jp: 2, ruangan: 'LAB IPA', tanggal_mulai: '2026-09-01', tanggal_selesai: '2026-10-31', lock_version: 4, jam_mulai: '09:00:00', jam_selesai: '10:30:00', is_active: false });
    assert.equal(elements.get('edit_jadwal_id').value, '3');
    assert.equal(elements.get('edit_lock_version').value, '4');
    assert.equal(elements.get('edit_jam_mulai').value, '09:00');
    assert.equal(elements.get('edit_jam_selesai').value, '10:30');
    assert.equal(elements.get('edit_ruangan').value, 'RUANG A');
    assert.equal(elements.get('edit_is_active').checked, false);
});

test('selecting a class without a room or clearing the assignment clears the previous room', () => {
    const { elements } = render({ create: { penugasan_mengajar_id: '10' } });
    const assignment = elements.get('create_penugasan_mengajar_id');
    assert.equal(elements.get('create_ruangan').value, 'RUANG A');
    assignment.value = '30';
    assignment.dispatch('change');
    assert.equal(elements.get('create_ruangan').value, '');
    assert.equal(elements.get('create_ruangan').placeholder, 'Belum diisi pada Data Kelas');
    assignment.value = '20';
    assignment.dispatch('change');
    assert.equal(elements.get('create_ruangan').value, 'RUANG B');
    assignment.value = '';
    assignment.dispatch('change');
    assert.equal(elements.get('create_ruangan').value, '');
    assert.equal(elements.get('create_ruangan').placeholder, 'Pilih penugasan terlebih dahulu');
});

test('replacement fields appear and become required only for a replacement', () => {
    const { elements, classes, change } = render();
    assert.equal(classes.has('hidden'), true);
    elements.get('change_tindakan').value = 'ganti';
    elements.get('change_tindakan').dispatch('change');
    assert.equal(classes.has('hidden'), false);
    assert.equal(elements.get('change_gtk_id').required, true);
    change({ id: 7, tanggal: '2026-12-14', gtk_id: 5, ruangan: 'LAB IPA', jam_mulai: '07:00:00', jam_selesai: '08:30:00' });
    assert.equal(classes.has('hidden'), true);
    assert.equal(elements.get('change_gtk_id').required, false);
    assert.equal(elements.get('change_sesi_id').value, '7');
    assert.equal(elements.get('change_alasan_perubahan').value, '');
    assert.equal(elements.get('change_jam_mulai').value, '07:00');
});

test('the delete confirmation keeps the selected schedule name and version', () => {
    const { elements, delete: confirm } = render();
    confirm({ nama: 'X A — Matematika — Senin', version: '4' });
    assert.equal(elements.get('deleteJadwalTitle').textContent, 'X A — Matematika — Senin');
    assert.equal(elements.get('delete_lock_version').value, '4');
});

const detailData = {
    kelas: 'X A', mapel: 'Matematika', guru: 'Guru Matematika', hari: 'Senin',
    waktu: '07:00–08:30', ruangan: 'RUANG A', jumlah_jp: 2, jp_per_minggu: 4,
    tahun_ajaran: '2026/2027', semester: 'Ganjil', masa_berlaku: '01/07/2026 s.d. 31/12/2026', status: 'Aktif',
};

test('the detail button opens its modal and displays all selected schedule information', () => {
    const { elements, opened, view } = render({}, [detailData]);
    view(0);
    for (const [name, value] of Object.entries(detailData)) {
        assert.equal(elements.get('show_jadwal_' + name).textContent, String(value));
    }
    assert.deepEqual(opened, ['modalShowJadwal']);
});

test('opening another schedule replaces previous detail values', () => {
    const next = { ...detailData, kelas: 'XI B', guru: 'Guru Pengganti', ruangan: 'LAB IPA', jumlah_jp: 3, status: 'Nonaktif' };
    const { elements, opened, view } = render({}, [detailData, next]);
    view(0);
    view(1);
    for (const [name, value] of Object.entries(next)) {
        assert.equal(elements.get('show_jadwal_' + name).textContent, String(value));
    }
    assert.deepEqual(opened, ['modalShowJadwal', 'modalShowJadwal']);
});

test('detail values are rendered as text without interpreting HTML', () => {
    const input = '<img src=x onerror=alert(1)>';
    const { elements, view } = render({}, [{ ...detailData, ruangan: input }]);
    Object.defineProperty(elements.get('show_jadwal_ruangan'), 'innerHTML', {
        set() { throw new Error('Schedule detail must use text content.'); },
    });
    view(0);
    assert.equal(elements.get('show_jadwal_ruangan').textContent, input);
});
