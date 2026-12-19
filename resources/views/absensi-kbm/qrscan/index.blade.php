@extends('layouts.app')

@section('content')
    <div id="qrAttendanceApp" data-store-url="{{ route('absensi-kbm.qrscan.store') }}" data-cakupan="{{ $cakupan }}" data-sesi-id="{{ $selectedSession?->id }}" data-can-create="{{ auth()->user()?->canAccessRoute('create') ? '1' : '0' }}" data-is-today="{{ $tanggal === today()->toDateString() ? '1' : '0' }}" data-total="{{ $totalMurid }}"
        data-qr-count="{{ $qrTerdaftar }}" data-class-count="{{ $kelasList->count() }}" data-subject-count="{{ $mapelList->count() }}"
        data-sesi-status="{{ $selectedSession?->status }}"
        data-sesi-start="{{ $selectedSession ? \Illuminate\Support\Carbon::parse($selectedSession->tanggal->toDateString().' '.$selectedSession->jam_mulai)->getTimestampMs() : '' }}"
        data-sesi-end="{{ $selectedSession ? \Illuminate\Support\Carbon::parse($selectedSession->tanggal->toDateString().' '.$selectedSession->jam_selesai)->getTimestampMs() : '' }}"
        data-reopen="{{ $errors->any() ? '1' : '0' }}" data-error="{{ session('error') }}">
        <x-page-header title="Scan QR Code">
            <x-slot:subtitle>Absensi harian dan per jam pelajaran dengan penyebutan nama murid &ndash; {{ $selectedSchool?->name }}</x-slot:subtitle>
            <x-slot:actions>
                <button type="button" class="btn-secondary" id="qrVoiceToggle" aria-pressed="true"><x-icon name="volume-2" size="16" /><span>Suara Aktif</span></button>
                <button type="button" class="btn-secondary" id="qrVoiceTest"><x-icon name="volume-2" size="16" />Tes Suara</button>
                <x-crud-button action="create" id="openAttendanceSession" icon="plus" text="Buat Sesi Pelajaran" />
            </x-slot:actions>
        </x-page-header>
        <x-alert type="success" />
        <x-alert type="error" />
        <x-alert type="validation" />
        <div class="card-surface mb-5">
            <form method="GET" action="{{ route('absensi-kbm.qrscan.index') }}" class="card-body form-grid-2col">
                <x-form-select name="cakupan" label="Jenis Absensi" :selected="$cakupan" :options="['harian' => 'Harian: Masuk / Pulang', 'pelajaran' => 'Per Jam Pelajaran']" onchange="this.form.submit()" />
                <x-form-input name="tanggal" type="date" label="Tanggal Rekap" :value="$tanggal" onchange="this.form.submit()" />
                @if ($cakupan === 'pelajaran')
                    <x-form-select name="sesi_id" label="Sesi Pelajaran" placeholder="Pilih sesi" :selected="$selectedSession?->id" :options="$sessions->mapWithKeys(fn ($sesi) => [$sesi->id => $sesi->kelas->nama . ' · ' . $sesi->mapel->nama . ' · ' . substr($sesi->jam_mulai, 0, 5) . '–' . substr($sesi->jam_selesai, 0, 5)])" onchange="this.form.submit()" />
                @endif
            </form>
        </div>
        <x-stats-grid>
            <x-stat-card icon="qr-code" label="QR Terdaftar" :value="$qrTerdaftar" color="primary" />
            <x-stat-card icon="user-check" label="Hadir"><span id="qrPresentCount">{{ $hadir }}</span></x-stat-card>
            <x-stat-card icon="users" label="Belum Absen" color="amber"><span id="qrAbsentCount">{{ max(0, $totalMurid - $hadir) }}</span></x-stat-card>
        </x-stats-grid>
        @if ($cakupan === 'pelajaran' && ! $selectedSession)
            <x-status-banner type="warning" title="Pilih sesi pelajaran">Buat atau pilih sesi kelas dan mata pelajaran sebelum melakukan scan QR.</x-status-banner>
        @elseif ($cakupan === 'harian' && $tanggal !== today()->toDateString())
            <x-status-banner type="info" title="Rekap tanggal sebelumnya">Pilih tanggal hari ini untuk melakukan pemindaian absensi harian.</x-status-banner>
        @endif
        <div class="kiosk-grid">
            <div class="card-surface">
                <div class="card-header"><strong>Pemindai QR</strong><span id="qrCameraStatus" class="badge badge-primary">Kamera Nonaktif</span></div>
                <div class="card-body space-y-4">
                    <div class="face-stage">
                        <video id="qrCamera" class="face-stage-video hidden" playsinline muted></video>
                        <div id="qrScanIndicator" class="face-stage-badge hidden" role="status" aria-live="polite">Mencari QR...</div>
                        <div id="qrCameraPlaceholder" class="face-stage-placeholder"><x-icon name="qr-code" size="48" /><span>Arahkan kartu QR ke kamera</span></div>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <x-crud-button action="create" id="qrCameraStart" icon="camera" text="Mulai Kamera" />
                        <button type="button" class="btn-secondary" id="qrCameraStop" disabled>Hentikan</button>
                    </div>
                    <x-form-select name="camera_id" id="qrCameraSelect" label="Kamera" placeholder="Kamera otomatis" />
                    <p class="form-hint">Posisikan seluruh QR di dalam bingkai pemindaian. Kamera memerlukan izin browser dan akses melalui HTTPS atau localhost. Scanner USB dapat digunakan pada kolom di bawah.</p>
                </div>
            </div>
            <div class="card-surface">
                <div class="card-header"><strong>Catat Kehadiran</strong></div>
                <div class="card-body space-y-4">
                    @if ($selectedSession)
                        <x-status-banner type="info" :title="$selectedSession->mapel->nama">{{ $selectedSession->kelas->nama }} · {{ substr($selectedSession->jam_mulai, 0, 5) }}–{{ substr($selectedSession->jam_selesai, 0, 5) }}</x-status-banner>
                    @endif
                    <form id="qrScanForm" method="POST" action="{{ route('absensi-kbm.qrscan.store') }}" data-no-progress>
                        @csrf
                        <x-form-input name="cakupan" type="hidden" :value="$cakupan" />
                        @if ($selectedSession)
                            <x-form-input name="sesi_id" type="hidden" :value="$selectedSession->id" />
                        @endif
                        @if ($cakupan === 'harian')
                            <x-form-select name="mode" id="qrDailyMode" label="Mode Harian" :options="['masuk' => 'Absen Masuk', 'pulang' => 'Absen Pulang']" selected="masuk" />
                            <x-form-input name="jam_batas_masuk" id="qrCutoff" type="time" label="Batas Jam Masuk" hint="Opsional. Scan setelah jam ini dicatat terlambat." />
                        @endif
                        <x-form-input name="qr_code" id="qrManualCode" label="Scanner USB / Kode QR" placeholder="Pindai dengan scanner USB lalu tekan Enter" autocomplete="off" spellcheck="false" />
                        <x-crud-button action="create" type="submit" id="qrManualSubmit" icon="user-check" text="Catat Absensi" />
                    </form>
                    <div class="kiosk-welcome-card" aria-live="polite">
                        <div id="qrWelcomeName" class="text-xl font-bold">Menunggu pemindaian</div>
                        <div id="qrWelcomeClass" class="text-sm text-slate-500"></div>
                        <p id="qrScanStatus" role="status">Nama murid akan disebutkan setelah kehadiran berhasil dicatat.</p>
                    </div>
                </div>
            </div>
        </div>
        <x-data-table title="{{ $cakupan === 'harian' ? 'Rekap Harian' : 'Rekap Sesi Pelajaran' }}" :total="$attendances->total()" total-label="Kehadiran">
            <thead><tr><th>Peserta Didik</th><th>Kelas</th>@if ($cakupan === 'harian')<th>Masuk</th><th>Pulang</th><th>Status</th><th>Metode</th>@else<th>Jam Hadir</th>@endif</tr></thead>
            <tbody id="qrAttendanceRows">
                @forelse ($attendances as $attendance)
                    <tr data-attendance-id="{{ $attendance->id }}">
                        <td data-field="nama_lengkap">{{ $attendance->murid?->nama_lengkap ?: 'Murid' }}</td>
                        <td data-field="kelas_nama">{{ $cakupan === 'harian' ? ($attendance->kelas?->nama ?: 'Tanpa Kelas') : $selectedSession->kelas->nama }}</td>
                        @if ($cakupan === 'harian')
                            <td data-field="jam_masuk">{{ $attendance->jam_masuk?->format('H:i:s') ?: '-' }}</td>
                            <td data-field="jam_pulang">{{ $attendance->jam_pulang?->format('H:i:s') ?: '-' }}</td>
                            <td data-field="status">{{ $attendance->status }}</td>
                            <td data-field="metode">{{ $attendance->metode }}</td>
                        @else
                            <td data-field="jam_hadir">{{ $attendance->jam_hadir->format('H:i:s') }}</td>
                        @endif
                    </tr>
                @empty
                    <tr data-empty><td colspan="{{ $cakupan === 'harian' ? 6 : 3 }}"><x-empty-state title="Belum ada kehadiran" description="Hasil pemindaian akan tampil di sini." icon="qr-code" /></td></tr>
                @endforelse
            </tbody>
        </x-data-table>
        <x-pagination-summary :paginator="$attendances" />
        <template id="qrAttendanceRowTemplate"><tr><td data-field="nama_lengkap"></td><td data-field="kelas_nama"></td>@if ($cakupan === 'harian')<td data-field="jam_masuk"></td><td data-field="jam_pulang"></td><td data-field="status"></td><td data-field="metode"></td>@else<td data-field="jam_hadir"></td>@endif</tr></template>
        @include('absensi-kbm.qrscan.create-session')
        <x-modal id="modalQrGuidance" title="Lengkapi Syarat Absensi QR" subtitle="Ikuti arahan berikut, kemudian coba kembali." :with-form="false">
            <div class="guideline-box">
                <div class="guideline-header"><x-icon name="alert-circle" size="15" /><span>Petunjuk yang perlu dilakukan</span></div>
                <ul id="qrGuidanceList" class="guideline-list" aria-live="polite"></ul>
            </div>
            <x-slot:footer>
                <button type="button" class="btn-primary" id="closeQrGuidance">Mengerti</button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/qr-attendance.js')
@endpush
