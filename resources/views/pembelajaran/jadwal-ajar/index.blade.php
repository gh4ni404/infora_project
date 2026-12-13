@extends('layouts.app')

@section('content')
    <x-page-header title="Jadwal Pelajaran">
        <x-slot:subtitle>Susun jadwal mingguan dan buka pertemuan untuk presensi pelajaran.</x-slot:subtitle>
        <x-slot:actions>
            <x-crud-button action="create" id="btnOpenCreateJadwal" title="Tambah Jadwal Pelajaran" :disabled="$penugasans->isEmpty()" />
        </x-slot:actions>
    </x-page-header>
    <x-alert type="success" />
    <x-alert type="error" />
    <x-alert type="validation" />
    @if ($penugasans->isEmpty())
        <x-status-banner type="info" title="Siapkan Penugasan Mengajar">
            Tetapkan guru, kelas, mata pelajaran, dan semester pada Penugasan Mengajar sebelum menyusun jadwal.
        </x-status-banner>
    @endif
    @if ($libur)
        <x-status-banner type="warning" title="Libur KBM">
            {{ $libur->judul_kegiatan }}. Pertemuan tidak dapat dibuka atau dipresensi pada tanggal yang dipilih.
        </x-status-banner>
    @endif
    <x-stats-grid>
        <x-stat-card icon="calendar" color="primary" label="Slot Jadwal" :value="$totalCount" />
        <x-stat-card icon="check-circle" color="success" label="Slot Aktif" :value="$activeCount" />
        <x-stat-card icon="users" color="amber" label="Penugasan Tersedia" :value="$penugasans->count()" />
        <x-stat-card icon="clock" color="cyan" label="Agenda pada Tanggal Dipilih" :value="count($agenda)" />
    </x-stats-grid>

    <div class="grid-split-1-1">
        <x-data-table route="{{ route('pembelajaran.jadwal-ajar.index') }}" search-placeholder="Cari guru, kelas, mata pelajaran, atau ruang..." :per-page="$perPageInput">
            <x-slot:filters>
                <x-form-select name="semester_id" id="filterSemesterJadwal" class="form-select-sm" :selected="$selectedSemesterId"
                    :options="[0 => 'Semua Semester'] + $semesters->mapWithKeys(fn ($semester) => [$semester->id => $semester->nama_lengkap])->all()" onchange="this.form.submit()" />
                <x-form-select name="kelas_id" id="filterKelasJadwal" class="form-select-sm" placeholder="Semua Kelas" :selected="request('kelas_id')"
                    :options="$kelasList->mapWithKeys(fn ($kelas) => [$kelas->id => $kelas->nama])" onchange="this.form.submit()" />
                <x-form-select name="gtk_id" id="filterGuruJadwal" class="form-select-sm" placeholder="Semua Guru" :selected="request('gtk_id')"
                    :options="$gtks->mapWithKeys(fn ($gtk) => [$gtk->id => $gtk->nama_lengkap])" onchange="this.form.submit()" />
                <x-form-select name="ruangan" id="filterRuangJadwal" class="form-select-sm" placeholder="Semua Ruang" :selected="request('ruangan')"
                    :options="$ruangans->mapWithKeys(fn ($ruang) => [$ruang => $ruang])" onchange="this.form.submit()" />
                <x-form-select name="hari" id="filterHariJadwal" class="form-select-sm" placeholder="Semua Hari" :selected="request('hari')" :options="$hariList" onchange="this.form.submit()" />
                <x-form-input name="tanggal" id="filterTanggalJadwal" type="date" :value="$tanggal" onchange="this.form.submit()" />
            </x-slot:filters>
            <thead><tr>
                <th>Hari &amp; Waktu</th><th>Kelas &amp; Mata Pelajaran</th><th>Guru</th><th class="text-right">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse ($jadwals as $jadwal)
                    @php
                        $jadwalDetail = [
                            'kelas' => $jadwal->penugasan->kelas->nama,
                            'mapel' => $jadwal->penugasan->mapel->nama,
                            'guru' => $jadwal->penugasan->gtk?->nama_lengkap ?? 'Guru tidak aktif',
                            'hari' => $hariList[$jadwal->hari],
                            'waktu' => substr($jadwal->jam_mulai, 0, 5) . '–' . substr($jadwal->jam_selesai, 0, 5),
                            'ruangan' => $jadwal->ruangan,
                            'jumlah_jp' => $jadwal->jumlah_jp,
                            'jp_per_minggu' => $jadwal->penugasan->jp_per_minggu,
                            'tahun_ajaran' => $jadwal->penugasan->tahunAjaran->tahun,
                            'semester' => $jadwal->penugasan->semester->label_semester,
                            'masa_berlaku' => $jadwal->tanggal_mulai->format('d/m/Y') . ' s.d. ' . $jadwal->tanggal_selesai->format('d/m/Y'),
                            'status' => $jadwal->is_active && $jadwal->penugasan->is_active ? 'Aktif' : 'Nonaktif',
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div class="font-semibold">{{ $hariList[$jadwal->hari] }}</div>
                            <div>{{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }}</div>
                            <span class="badge {{ $jadwal->is_active && $jadwal->penugasan->is_active ? 'badge-success' : 'badge-muted' }}">{{ $jadwalDetail['status'] }}</span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold">{{ $jadwal->penugasan->kelas->nama }}</span>
                                <x-crud-button action="view" data-view-jadwal title="Lihat Detail Jadwal"
                                    data-jadwal="{{ json_encode($jadwalDetail) }}" />
                            </div>
                            <div>{{ $jadwal->penugasan->mapel->nama }}</div>
                        </td>
                        <td>{{ $jadwal->penugasan->gtk?->nama_lengkap ?? 'Guru tidak aktif' }}</td>
                        <td class="text-right"><x-table-actions>
                            <x-crud-button action="edit" data-edit-jadwal title="Ubah Jadwal Pelajaran"
                                data-jadwal="{{ json_encode($jadwal->attributesToArray()) }}" data-action="{{ route('pembelajaran.jadwal-ajar.update', $jadwal) }}" />
                            <x-crud-button action="delete" data-delete-jadwal title="Hapus Jadwal Pelajaran" data-version="{{ $jadwal->lock_version }}"
                                data-nama="{{ $jadwal->penugasan->kelas->nama . ' — ' . $jadwal->penugasan->mapel->nama . ' — ' . $hariList[$jadwal->hari] }}"
                                data-action="{{ route('pembelajaran.jadwal-ajar.destroy', $jadwal) }}" />
                        </x-table-actions></td>
                    </tr>
                @empty
                    <x-empty-state colspan="4" icon="calendar" text="Belum ada jadwal pelajaran yang sesuai dengan filter." />
                @endforelse
            </tbody>
            <x-slot:footer><x-pagination-summary :paginator="$jadwals" /></x-slot:footer>
        </x-data-table>

        <x-data-table title="Agenda Pertemuan" :subtitle="\Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y')">
            <thead><tr><th>Waktu &amp; Ruang</th><th>Kelas &amp; Mata Pelajaran</th><th>Guru Pelaksana</th><th>Status &amp; Presensi</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($agenda as $item)
                    @php
                        $jadwal = $item['jadwal'];
                        $sesi = $item['sesi'];
                        $guruId = $sesi?->gtk_id ?? $jadwal->penugasan->gtk_id;
                        $canTeach = $user->isSuperAdmin() || $user->isAdmin() || $user->gtk?->id === $guruId;
                    @endphp
                    <tr>
                        <td>{{ substr($sesi?->jam_mulai ?? $jadwal->jam_mulai, 0, 5) }}–{{ substr($sesi?->jam_selesai ?? $jadwal->jam_selesai, 0, 5) }}
                            <div class="text-xs text-muted">{{ $sesi?->ruangan ?? $jadwal->ruangan }}</div></td>
                        <td><div class="font-semibold">{{ $sesi?->jadwal_snapshot['kelas'] ?? $jadwal->penugasan->kelas->nama }}</div>
                            {{ $sesi?->jadwal_snapshot['mapel'] ?? $jadwal->penugasan->mapel->nama }}
                            @if ($sesi?->asal)<div class="text-xs text-muted">Pengganti pertemuan {{ $sesi->asal->tanggal->format('d/m/Y') }}</div>@endif</td>
                        <td>{{ $sesi?->jadwal_snapshot['guru'] ?? $jadwal->penugasan->gtk?->nama_lengkap ?? 'Guru tidak aktif' }}</td>
                        <td>
                            <span class="badge {{ $sesi?->status === 'dibatalkan' ? 'badge-danger' : ($sesi?->status === 'dibuka' ? 'badge-success' : 'badge-muted') }}">
                                {{ $sesi?->status === 'dibatalkan' ? 'Dibatalkan' : ($sesi?->status === 'dibuka' ? 'Dibuka' : ($libur ? 'Libur KBM' : 'Direncanakan')) }}
                            </span>
                            @if ($sesi?->status === 'dibuka')
                                <div class="text-xs text-muted">{{ $sesi->absensis_count }} hadir / {{ count($sesi->peserta_murid_ids ?? []) }} peserta</div>
                            @endif
                            @if ($sesi?->alasan_perubahan)<div class="text-xs text-muted">{{ $sesi->alasan_perubahan }}</div>@endif
                        </td>
                        <td class="text-right"><x-table-actions>
                            @if ($sesi?->status === 'dibuka' && ! $libur)
                                <x-crud-button action="view" tag="link" title="Buka Presensi QR"
                                    :href="route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'tanggal' => $tanggal, 'sesi_id' => $sesi->id])" />
                            @elseif ($sesi?->status !== 'dibatalkan' && $canTeach)
                                <form method="POST" action="{{ $sesi ? route('pembelajaran.jadwal-ajar.sesi.buka', $sesi) : route('pembelajaran.jadwal-ajar.sesi.store', $jadwal) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                    <x-crud-button action="create" type="submit" title="Buka Pertemuan" text="Buka" icon="play"
                                        :disabled="$tanggal !== today()->toDateString() || $libur !== null" />
                                </form>
                            @endif
                            @if ($sesi && $sesi->status !== 'dibatalkan' && $canTeach)
                                <x-crud-button action="edit" data-change-sesi title="Ubah Pertemuan"
                                    data-sesi="{{ json_encode(['id' => $sesi->id, 'tanggal' => $tanggal, 'gtk_id' => $sesi->gtk_id, 'jam_mulai' => $sesi->jam_mulai, 'jam_selesai' => $sesi->jam_selesai, 'ruangan' => $sesi->ruangan]) }}"
                                    data-action="{{ route('pembelajaran.jadwal-ajar.sesi.update', $sesi) }}" />
                            @endif
                        </x-table-actions></td>
                    </tr>
                @empty
                    <x-empty-state colspan="5" icon="calendar" text="Tidak ada agenda pertemuan pada tanggal ini." />
                @endforelse
            </tbody>
        </x-data-table>
    </div>

    <datalist id="ruanganJadwal">@foreach ($ruangans as $ruang)<option value="{{ $ruang }}">@endforeach</datalist>
    @include('pembelajaran.jadwal-ajar.create')
    @include('pembelajaran.jadwal-ajar.edit')
    @include('pembelajaran.jadwal-ajar.show')
    @include('pembelajaran.jadwal-ajar.sesi')
    <x-modal name="delete" id="modalDeleteJadwal" form-id="formDeleteJadwal" cancel-btn-id="btnCancelDeleteJadwal"
        badge-id="deleteJadwalBadge" item-title-id="deleteJadwalTitle" message-id="deleteJadwalMessage">
        <x-slot:hiddenInputs><x-form-input type="hidden" name="lock_version" id="delete_lock_version" /></x-slot:hiddenInputs>
    </x-modal>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function syncAssignment(prefix, reset = false) {
                const selected = document.getElementById(prefix + '_penugasan_mengajar_id').selectedOptions[0];
                ['tanggal_mulai', 'tanggal_selesai'].forEach(function (field) {
                    const input = document.getElementById(prefix + '_' + field);
                    input.min = selected?.dataset.mulai || '';
                    input.max = selected?.dataset.selesai || '';
                    if (reset || !input.value) {
                        input.value = field === 'tanggal_mulai' ? input.min : input.max;
                    }
                });
                const room = document.getElementById(prefix + '_ruangan');
                room.value = selected?.dataset.ruangan || '';
                room.placeholder = selected?.value ? 'Belum diisi pada Data Kelas' : 'Pilih penugasan terlebih dahulu';
                document.getElementById(prefix + '_jumlah_jp').max = selected?.dataset.jp || '255';
            }
            ['create', 'edit'].forEach(function (prefix) {
                document.getElementById(prefix + '_penugasan_mengajar_id').addEventListener('change', () => syncAssignment(prefix, true));
                syncAssignment(prefix);
            });
            InforaModals.setup('modalCreateJadwal', { cancelBtnId: 'btnCancelCreateJadwal' });
            InforaModals.bindOpenButton('btnOpenCreateJadwal', 'modalCreateJadwal');
            InforaModals.setup('modalEditJadwal', { cancelBtnId: 'btnCancelEditJadwal' });
            InforaModals.bindEditButtons('[data-edit-jadwal]', 'modalEditJadwal', function (modal, data) {
                document.getElementById('edit_jadwal_id').value = data.id;
                ['penugasan_mengajar_id', 'hari', 'jumlah_jp', 'tanggal_mulai', 'tanggal_selesai', 'lock_version'].forEach(function (field) {
                    document.getElementById('edit_' + field).value = data[field];
                });
                ['jam_mulai', 'jam_selesai'].forEach(function (field) {
                    document.getElementById('edit_' + field).value = data[field].slice(0, 5);
                });
                document.getElementById('edit_is_active').checked = data.is_active;
                syncAssignment('edit');
            });
            InforaModals.setup('modalShowJadwal', { cancelBtnId: 'btnCloseShowJadwal' });
            document.querySelectorAll('[data-view-jadwal]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const data = JSON.parse(button.dataset.jadwal);
                    ['kelas', 'mapel', 'guru', 'hari', 'waktu', 'ruangan', 'jumlah_jp', 'jp_per_minggu', 'tahun_ajaran', 'semester', 'masa_berlaku', 'status'].forEach(function (field) {
                        document.getElementById('show_jadwal_' + field).textContent = data[field];
                    });
                    InforaModals.open('modalShowJadwal');
                });
            });
            InforaModals.setup('modalDeleteJadwal', { cancelBtnId: 'btnCancelDeleteJadwal' });
            InforaModals.bindDeleteButtons('[data-delete-jadwal]', 'modalDeleteJadwal', function (modal, button) {
                document.getElementById('deleteJadwalBadge').textContent = 'Jadwal Pelajaran';
                document.getElementById('deleteJadwalTitle').textContent = button.dataset.nama;
                document.getElementById('deleteJadwalMessage').textContent = 'Hapus slot ini? Jadwal yang sudah memiliki pertemuan harus dinonaktifkan.';
                document.getElementById('delete_lock_version').value = button.dataset.version;
            });
            function syncReplacement() {
                const replace = document.getElementById('change_tindakan').value === 'ganti';
                document.getElementById('replacementFields').classList.toggle('hidden', !replace);
                ['tanggal', 'gtk_id', 'jam_mulai', 'jam_selesai', 'ruangan'].forEach(function (field) {
                    document.getElementById('change_' + field).required = replace;
                });
            }
            document.getElementById('change_tindakan').addEventListener('change', syncReplacement);
            InforaModals.setup('modalChangeSesi', { cancelBtnId: 'btnCancelChangeSesi' });
            InforaModals.bindEditButtons('[data-change-sesi]', 'modalChangeSesi', function (modal, data) {
                document.getElementById('change_sesi_id').value = data.id;
                ['tanggal', 'gtk_id', 'ruangan'].forEach(function (field) {
                    document.getElementById('change_' + field).value = data[field];
                });
                ['jam_mulai', 'jam_selesai'].forEach(function (field) {
                    document.getElementById('change_' + field).value = data[field].slice(0, 5);
                });
                document.getElementById('change_tindakan').value = 'batal';
                document.getElementById('change_alasan_perubahan').value = '';
                syncReplacement();
            });
            syncReplacement();
            window.hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
            window.errorMethod = @json(old('_method'));
            InforaModals.reopenOnError({ create: 'modalCreateJadwal', edit: 'modalEditJadwal' });
        });
    </script>
@endsection
