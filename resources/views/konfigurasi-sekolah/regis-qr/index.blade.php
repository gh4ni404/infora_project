@extends('layouts.app')

@section('content')
    <div id="qrRegistrationApp" data-reopen="{{ $errors->any() ? '1' : '0' }}">
        <x-page-header title="Pendaftaran Kode QR">
            <x-slot:subtitle>Kelola QR peserta didik untuk absensi harian dan per pelajaran &ndash; {{ $selectedSchool?->name }}</x-slot:subtitle>
            <x-slot:actions>
                <x-crud-button action="create" id="openQrRegistration" icon="qr-code" text="Daftarkan Murid" />
            </x-slot:actions>
        </x-page-header>
        <x-alert type="success" />
        <x-alert type="error" />
        <x-alert type="validation" />
        <x-stats-grid>
            <x-stat-card icon="users" label="Murid Aktif" :value="$totalMurid" color="primary" />
            <x-stat-card icon="qr-code" label="QR Terdaftar" :value="$terdaftar" color="success" />
            <x-stat-card icon="user-plus" label="Belum Terdaftar" :value="$totalMurid - $terdaftar" color="amber" />
        </x-stats-grid>
        <x-status-banner type="info" title="Satu QR untuk dua jenis absensi">
            QR dapat diunduh sebagai kartu untuk dicetak. Membuat ulang atau mencabut QR akan menonaktifkan kode lama.
        </x-status-banner>
        <x-data-table :route="route('konfigurasi-sekolah.regis-qr.index')" search-placeholder="Cari nama, NIS, atau NISN..." :total="$murids->total()" total-label="Murid" :per-page="$perPageInput">
            <x-slot:filters>
                <x-form-select name="kelas_id" placeholder="Semua Kelas" :selected="request('kelas_id')" :options="$kelasList->pluck('nama', 'id')" onchange="this.form.submit()" />
                <x-form-select name="qr_status" placeholder="Semua Status QR" :selected="request('qr_status')" :options="['terdaftar' => 'Terdaftar', 'belum' => 'Belum Terdaftar']" onchange="this.form.submit()" />
            </x-slot:filters>
            <thead><tr><th>No</th><th>Peserta Didik</th><th>Kelas</th><th>Status QR</th><th>Terdaftar</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($murids as $murid)
                    <tr>
                        <td>{{ $murids->firstItem() + $loop->index }}</td>
                        <td><div class="font-semibold">{{ $murid->nama_lengkap }}</div><div class="text-xs text-slate-500">NIS: {{ $murid->nis ?: '-' }}</div></td>
                        <td>{{ $murid->kelas?->nama ?: 'Tanpa Kelas' }}</td>
                        <td><span class="badge {{ $murid->qr_token ? 'badge-success' : 'badge-warning' }}">{{ $murid->qr_token ? 'Terdaftar' : 'Belum Terdaftar' }}</span></td>
                        <td>{{ $murid->qr_registered_at?->format('d/m/Y H:i') ?: '-' }}</td>
                        <td>
                            <x-table-actions align="right">
                                @if ($murid->qr_token)
                                    <x-crud-button action="view" title="Lihat dan unduh QR" icon="qr-code" data-qr-show="{{ route('konfigurasi-sekolah.regis-qr.show', $murid) }}" />
                                    <x-crud-button action="edit" title="Buat ulang QR" icon="refresh-cw" data-qr-regenerate="{{ route('konfigurasi-sekolah.regis-qr.update', $murid) }}" data-name="{{ $murid->nama_lengkap }}" />
                                    <x-crud-button action="delete" title="Cabut QR" data-qr-revoke="{{ route('konfigurasi-sekolah.regis-qr.destroy', $murid) }}" data-name="{{ $murid->nama_lengkap }}" />
                                @else
                                    <x-crud-button action="create" title="Daftarkan QR" icon="qr-code" data-qr-register="{{ $murid->id }}" />
                                @endif
                            </x-table-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Murid tidak ditemukan" description="Tambahkan data murid atau sesuaikan filter pencarian." icon="users" /></td></tr>
                @endforelse
            </tbody>
        </x-data-table>
        <x-pagination-summary :paginator="$murids" />
        @include('konfigurasi-sekolah.regis-qr.create')
        <x-modal id="modalQrCard" title="Kartu QR Murid" :with-form="false">
            <p id="qrCardStatus" role="status">Memuat kartu QR...</p>
            <img id="qrCardPreview" class="code-image hidden" alt="Kartu QR murid" />
            <x-slot:footer>
                <button type="button" class="btn-secondary" id="closeQrCard">Tutup</button>
                <a id="downloadQrCard" class="btn-primary btn-download hidden" data-no-progress download>Unduh Kartu PNG</a>
            </x-slot:footer>
        </x-modal>
        <x-modal name="confirm" id="modalQrRegenerate" title="Buat Ulang QR?" method="PATCH" form-id="qrRegenerateForm" message-id="qrRegenerateMessage" item-title-id="qrRegenerateName" badge-id="qrRegenerateBadge" hint-id="qrRegenerateHint" cancel-btn-id="cancelQrRegenerate" />
        <x-modal name="delete" id="modalQrRevoke" title="Cabut QR Murid?" form-id="qrRevokeForm" message-id="qrRevokeMessage" item-title-id="qrRevokeName" badge-id="qrRevokeBadge" hint-id="qrRevokeHint" cancel-btn-id="cancelQrRevoke" />
    </div>
@endsection

@push('scripts')
    @vite('resources/js/qr-registration.js')
@endpush
