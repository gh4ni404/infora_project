@extends('layouts.app')

@section('content')
    <x-page-header title="Hapus Data Sekolah" subtitle="Hapus profil sekolah dan seluruh data terkait secara permanen" />

    <x-alert type="success" />
    <x-alert type="error" />
    <x-alert type="validation" />

    @if ($school)
        <div class="card-surface">
            <div class="card-header">
                <div>
                    <span class="table-cell-bold">{{ $school->name }}</span>
                    <div class="form-hint">NPSN: {{ $school->npsn }}</div>
                </div>
            </div>
            <div class="card-body">
                <x-status-banner type="danger" title="Penghapusan permanen">
                    Seluruh data milik sekolah ini akan dihapus, termasuk akun pengguna, guru dan tenaga kependidikan,
                    murid, data akademik, jadwal, absensi, pendaftaran wajah dan QR, serta berkas unggahan.
                    Data yang sebelumnya dinonaktifkan atau dihapus sementara juga ikut dihapus.
                    Tindakan ini tidak dapat dibatalkan.
                </x-status-banner>

                <p class="form-hint">Data wilayah, referensi, menu, template hak akses, dan akun Super Admin yang tidak terikat sekolah tetap tersedia.</p>

                <form method="POST" action="{{ route('system.delete-schools.destroy', $school) }}">
                    @csrf
                    @method('DELETE')
                    <x-form-input
                        name="confirm_keyword"
                        label="Konfirmasi penghapusan"
                        placeholder="Ketik HAPUS"
                        hint="Ketik HAPUS dengan huruf kapital untuk menghapus sekolah di atas beserta seluruh datanya."
                        autocomplete="off"
                        required
                    />
                    <x-crud-button action="delete" type="submit" title="Hapus permanen data sekolah" text="Hapus Permanen Data Sekolah" />
                </form>
            </div>
        </div>
    @else
        <div class="card-surface">
            <x-empty-state :colspan="0" icon="school" title="Tidak ada data sekolah" text="Profil sekolah dan data terkait belum tersedia atau sudah dihapus." />
        </div>
    @endif
@endsection
