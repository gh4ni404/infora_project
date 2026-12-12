@extends('layouts.app')

@section('content')
    <x-page-header title="Penugasan Mengajar">
        <x-slot:subtitle>
            Kelola guru pengampu, mata pelajaran, kelas, dan beban jam per semester
            @if ($selectedSchool)
                &ndash; <strong class="text-brand">{{ $selectedSchool->name }}</strong>
            @endif
        </x-slot:subtitle>
        <x-slot:actions>
            <x-crud-button action="create" id="btnOpenImportPenugasan" icon="upload" title="Import Penugasan Mengajar dari Excel"
                :disabled="! $selectedSchool || $tahunAjarans->isEmpty() || $semesters->isEmpty()" />
            <x-crud-button action="create" id="btnOpenCreatePenugasan" title="Tambah Penugasan Mengajar"
                :disabled="! $selectedSchool || $tahunAjarans->isEmpty() || $semesters->isEmpty() || $gtks->isEmpty() || $kelasList->isEmpty() || $mapels->isEmpty()" />
        </x-slot:actions>
    </x-page-header>

    <x-alert type="success" />
    <x-alert type="error" />
    <x-alert type="validation" />
    @if (session('penugasan_import_errors'))
        <x-status-banner type="warning" title="Data yang Dilewati (Maksimal 10 Rincian)">
            <ul class="guideline-list">
                @foreach (session('penugasan_import_errors') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-status-banner>
    @endif
    @if (! $selectedSchool || $tahunAjarans->isEmpty() || $semesters->isEmpty() || $gtks->isEmpty() || $kelasList->isEmpty() || $mapels->isEmpty())
        <x-status-banner type="info" title="Lengkapi Data Dasar">
            Siapkan profil sekolah, tahun ajaran, semester, data guru, kelas, dan mata pelajaran sebelum menambah penugasan.
        </x-status-banner>
    @endif

    <x-stats-grid>
        <x-stat-card icon="users" color="primary" label="Total Penugasan" :value="$totalCount" />
        <x-stat-card icon="check-circle" color="success" label="Penugasan Aktif" :value="$activeCount" />
        <x-stat-card icon="award" color="amber" label="Guru Ditugaskan" :value="$guruCount" />
        <x-stat-card icon="building" color="cyan" label="Kelas Terlayani" :value="$kelasCount" />
    </x-stats-grid>

    <x-data-table route="{{ route('rombel.penugasan-mengajar.index') }}"
        search-placeholder="Cari guru, NIP, mata pelajaran, atau kelas..." :per-page="$perPageInput">
        <x-slot:filters>
            <x-form-select name="tahun_ajaran_id" id="filterTahunPenugasan" class="form-select-sm"
                :selected="$selectedTahunAjaranId" onchange="this.form.elements.semester_id.value = 'semua'; this.form.elements.kelas_id.value = ''; this.form.submit()"
                :options="['semua' => 'Semua Tahun Ajaran', ...$tahunAjarans->mapWithKeys(fn ($tahun) => [$tahun->id => $tahun->tahun])->all()]" />
            <x-form-select name="semester_id" id="filterSemesterPenugasan" class="form-select-sm"
                :selected="$selectedSemesterId" onchange="this.form.submit()"
                :options="['semua' => 'Semua Semester', ...($selectedTahunAjaranId ? $periodSemesters : $semesters)->mapWithKeys(fn ($semester) => [
                    $semester->id => $semester->nama_lengkap,
                ])->all()]" />
            <x-form-select name="gtk_id" id="filterGuruPenugasan" class="form-select-sm" placeholder="Semua Guru"
                :selected="request('gtk_id')" onchange="this.form.submit()"
                :options="$gtks->mapWithKeys(fn ($gtk) => [$gtk->id => $gtk->nama_lengkap])" />
            <x-form-select name="kelas_id" id="filterKelasPenugasan" class="form-select-sm" placeholder="Semua Kelas"
                :selected="request('kelas_id')" onchange="this.form.submit()"
                :options="($selectedTahunAjaranId ? $kelasList->where('tahun_ajaran_id', $selectedTahunAjaranId) : $kelasList)->mapWithKeys(fn ($kelas) => [$kelas->id => $kelas->nama])" />
            <x-form-select name="status" id="filterStatusPenugasan" class="form-select-sm" placeholder="Semua Status"
                :selected="request('status')" onchange="this.form.submit()" :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" />
        </x-slot:filters>
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Guru Pengampu</th>
                <th>Kelas &amp; Mata Pelajaran</th>
                <th>Periode</th>
                <th class="text-center">JP / Minggu</th>
                <th>Masa Berlaku</th>
                <th class="text-center">Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($penugasans as $index => $penugasan)
                <tr>
                    <td class="text-center text-muted">{{ $penugasans->firstItem() + $index }}</td>
                    <td>
                        <div class="font-semibold text-main">{{ $penugasan->gtk->nama_bergelar }}</div>
                        @if ($penugasan->gtk->nip)
                            <div class="text-xs text-muted">{{ $penugasan->gtk->nip }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="font-semibold text-main">{{ $penugasan->kelas->nama }}</div>
                        <div class="text-sm">{{ $penugasan->mapel->nama }}</div>
                        @if ($penugasan->keterangan)
                            <div class="text-xs text-muted">{{ $penugasan->keterangan }}</div>
                        @endif
                    </td>
                    <td>{{ $penugasan->tahunAjaran->tahun }}<div class="text-xs text-muted">{{ $penugasan->semester->label_semester }}</div></td>
                    <td class="text-center">{{ $penugasan->jp_per_minggu }}</td>
                    <td>{{ $penugasan->tanggal_mulai->format('d/m/Y') }}<div class="text-xs text-muted">s.d. {{ $penugasan->tanggal_selesai->format('d/m/Y') }}</div></td>
                    <td class="text-center">
                        <span class="badge {{ $penugasan->is_active ? 'badge-success' : 'badge-muted' }}">{{ $penugasan->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="text-right">
                        <x-table-actions>
                            <x-crud-button action="edit" data-edit-penugasan title="Ubah Penugasan Mengajar"
                                data-penugasan="{{ json_encode($penugasan->attributesToArray()) }}"
                                data-action="{{ route('rombel.penugasan-mengajar.update', $penugasan) }}" />
                            <x-crud-button action="delete" data-delete-penugasan title="Hapus Penugasan Mengajar"
                                data-nama="{{ $penugasan->gtk->nama_lengkap . ' — ' . $penugasan->mapel->nama . ' — ' . $penugasan->kelas->nama }}"
                                data-version="{{ $penugasan->lock_version }}"
                                data-action="{{ route('rombel.penugasan-mengajar.destroy', $penugasan) }}" />
                        </x-table-actions>
                    </td>
                </tr>
            @empty
                <x-empty-state icon="users" colspan="8" text="Belum ada penugasan mengajar yang sesuai dengan filter." />
            @endforelse
        </tbody>
        <x-slot:footer><x-pagination-summary :paginator="$penugasans" /></x-slot:footer>
    </x-data-table>

    @include('rombel.penugasan-mengajar.create')
    @include('rombel.penugasan-mengajar.edit')
    @include('rombel.penugasan-mengajar.import')
    <x-modal name="delete" id="modalDeletePenugasan" form-id="formDeletePenugasan"
        cancel-btn-id="btnCancelDeletePenugasan" badge-id="deletePenugasanBadge"
        message-id="deletePenugasanMessage" item-title-id="deletePenugasanTitle">
        <x-slot:hiddenInputs>
            <x-form-input type="hidden" name="lock_version" id="delete_lock_version" />
        </x-slot:hiddenInputs>
    </x-modal>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function filterPeriod(prefix, resetDates = false) {
                const tahun = document.getElementById(prefix + '_tahun_ajaran_id');
                const semester = document.getElementById(prefix + '_semester_id');
                const kelas = document.getElementById(prefix + '_kelas_id');
                [semester, kelas].forEach(function (select) {
                    Array.from(select.options).forEach(function (option) {
                        const unavailable = option.value !== '' && option.dataset.tahun !== tahun.value;
                        option.hidden = unavailable;
                        option.disabled = unavailable;
                    });
                    if (select.selectedOptions[0]?.disabled) {
                        select.value = '';
                    }
                });
                if (!semester.value) {
                    const options = Array.from(semester.options).filter(option => option.value !== '' && !option.disabled);
                    const selected = options.find(option => option.dataset.aktif === '1') || options[0];
                    semester.value = selected?.value || '';
                }
                setDates(prefix, resetDates);
            }

            function setDates(prefix, reset = false) {
                const semester = document.getElementById(prefix + '_semester_id').selectedOptions[0];
                ['tanggal_mulai', 'tanggal_selesai'].forEach(function (field) {
                    const input = document.getElementById(prefix + '_' + field);
                    const value = field === 'tanggal_mulai' ? semester?.dataset.mulai : semester?.dataset.selesai;
                    if (reset || !input.value) {
                        input.value = value || '';
                    }
                    input.min = semester?.dataset.mulai || '';
                    input.max = semester?.dataset.selesai || '';
                });
            }

            ['create', 'edit'].forEach(function (prefix) {
                document.getElementById(prefix + '_tahun_ajaran_id').addEventListener('change', () => filterPeriod(prefix, true));
                document.getElementById(prefix + '_semester_id').addEventListener('change', () => setDates(prefix, true));
                filterPeriod(prefix);

                const mapel = document.getElementById(prefix + '_mapel_id');
                const jp = document.getElementById(prefix + '_jp_per_minggu');
                const fillJpFromMapel = () => {
                    jp.value = mapel.selectedOptions[0]?.dataset.bebanJam || '';
                };
                mapel.addEventListener('change', fillJpFromMapel);
                if (!jp.value) {
                    fillJpFromMapel();
                }
            });

            const importTahun = document.getElementById('import_tahun_ajaran_id');
            const importSemester = document.getElementById('import_semester_id');
            const filterImportSemester = () => {
                Array.from(importSemester.options).forEach(function (option) {
                    const unavailable = option.value !== '' && option.dataset.tahun !== importTahun.value;
                    option.hidden = unavailable;
                    option.disabled = unavailable;
                });
                if (!importSemester.value || importSemester.selectedOptions[0]?.disabled) {
                    const options = Array.from(importSemester.options).filter(option => option.value !== '' && !option.disabled);
                    importSemester.value = (options.find(option => option.dataset.aktif === '1') || options[0])?.value || '';
                }
            };
            importTahun.addEventListener('change', filterImportSemester);
            filterImportSemester();
            InforaModals.setup('modalImportPenugasan', { cancelBtnId: 'btnCancelImportPenugasan' });
            InforaModals.bindOpenButton('btnOpenImportPenugasan', 'modalImportPenugasan');

            InforaModals.setup('modalCreatePenugasan', { cancelBtnId: 'btnCancelCreatePenugasan' });
            InforaModals.bindOpenButton('btnOpenCreatePenugasan', 'modalCreatePenugasan');
            InforaModals.setup('modalEditPenugasan', { cancelBtnId: 'btnCancelEditPenugasan' });
            InforaModals.bindEditButtons('[data-edit-penugasan]', 'modalEditPenugasan', function (modal, data) {
                document.getElementById('edit_tahun_ajaran_id').value = data.tahun_ajaran_id;
                document.getElementById('edit_semester_id').value = data.semester_id;
                filterPeriod('edit');
                ['gtk_id', 'kelas_id', 'mapel_id', 'jp_per_minggu', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'lock_version'].forEach(function (field) {
                    document.getElementById('edit_' + field).value = data[field] ?? '';
                });
                document.getElementById('edit_penugasan_id').value = data.id;
                document.getElementById('edit_is_active').checked = data.is_active;
            });
            InforaModals.setup('modalDeletePenugasan', { cancelBtnId: 'btnCancelDeletePenugasan' });
            InforaModals.bindDeleteButtons('[data-delete-penugasan]', 'modalDeletePenugasan', function (modal, button) {
                document.getElementById('deletePenugasanBadge').textContent = 'Penugasan Mengajar';
                document.getElementById('deletePenugasanTitle').textContent = button.dataset.nama;
                document.getElementById('deletePenugasanMessage').textContent = 'Hapus penugasan mengajar berikut?';
                document.getElementById('delete_lock_version').value = button.dataset.version;
            });

            window.hasValidationErrors = {{ $errors->any() && old('_method') !== 'DELETE' ? 'true' : 'false' }};
            window.errorMethod = @json(old('_method'));
            InforaModals.reopenOnError({ create: 'modalCreatePenugasan', edit: 'modalEditPenugasan' });
        });
    </script>
@endsection
