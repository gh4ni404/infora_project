<x-modal name="import" id="modalImportPenugasan" title="Import Penugasan Mengajar dari Excel"
    :subtitle="'Unggah pembagian tugas mengajar untuk ' . ($selectedSchool?->name ?? 'sekolah aktif')"
    action="{{ route('rombel.penugasan-mengajar.import') }}" form-id="formImportPenugasan"
    cancel-btn-id="btnCancelImportPenugasan" confirm-btn-id="btnSubmitImportPenugasan"
    template-url="{{ route('rombel.penugasan-mengajar.template') }}" :school-id="$selectedSchoolId"
    :guidelines="[
        'Pilih tahun ajaran dan semester tujuan, gunakan template, dan hapus baris contoh.',
        'Kolom wajib: <strong>Identitas Guru</strong>, <strong>Kode Kelas</strong>, dan <strong>Kode Mapel</strong>.',
        'Identitas Guru diisi <strong>NIK guru</strong> dari lembar Panduan & Referensi. Guru, kelas, dan mapel harus aktif.',
        'Kode kelas harus sesuai tahun ajaran tujuan. Referensi yang tidak ditemukan atau ambigu akan dilewati.',
        'JP diisi 1–255. Jika kosong, data baru mengambil beban jam mapel dan data lama mempertahankan JP tersimpan.',
        'Tanggal memakai format <strong>YYYY-MM-DD</strong>. Tanggal yang kosong mengikuti batas semester tujuan.',
        'Guru, kelas, mapel, semester, dan kedua tanggal yang sama memperbarui penugasan dengan izin <strong>Ubah</strong>.',
        'Data baru otomatis aktif. Status dan keterangan tidak diimpor. Penugasan aktif yang tumpang tindih ditolak.',
        'Data yang tidak valid dilewati dan dilaporkan setelah proses impor.',
    ]">
    <div class="form-grid-2col">
        <x-form-select name="tahun_ajaran_id" id="import_tahun_ajaran_id" label="Tahun Ajaran Tujuan"
            placeholder="Pilih tahun ajaran" :selected="$selectedTahunAjaranId ?: null"
            :options="$tahunAjarans->pluck('tahun', 'id')->all()" required />
        <x-form-select name="semester_id" id="import_semester_id" label="Semester Tujuan"
            placeholder="Pilih semester" :selected="$selectedSemesterId ?: null"
            :options="$semesters->pluck('label_semester', 'id')->all()"
            :option-attributes="$semesters->mapWithKeys(fn ($semester) => [$semester->id => [
                'data-tahun' => $semester->tahun_ajaran_id,
                'data-aktif' => $semester->is_active ? '1' : '0',
            ]])->all()" required />
    </div>
</x-modal>
