<x-modal name="import" id="modalImportKelas" title="Import Data Kelas dari Excel"
    :subtitle="'Unggah data kelas untuk ' . ($selectedSchool?->name ?? 'sekolah aktif')"
    action="{{ route('rombel.kelas.import') }}" form-id="formImportKelas"
    cancel-btn-id="btnCancelImportKelas" confirm-btn-id="btnSubmitImportKelas"
    template-url="{{ route('rombel.kelas.template') }}" :school-id="$selectedSchoolId"
    :guidelines="[
        'Pilih tahun ajaran tujuan, gunakan template, dan hapus baris contoh sebelum mengisi data sekolah.',
        'Kolom wajib: <strong>Kode Kelas</strong>, <strong>Nama Kelas</strong>, dan <strong>Kode Tingkatan</strong>.',
        'Kode Tingkatan, Kode Jurusan, dan NIP Wali Kelas mengikuti data aktif pada lembar <strong>Panduan & Referensi</strong>.',
        'Kode yang sama pada tahun ajaran tujuan memperbarui kelas dan memerlukan izin <strong>Ubah</strong>.',
        'Kolom opsional kosong mempertahankan nilai lama. Kapasitas diisi 1–100 murid; data baru yang kosong memakai 36.',
        'Data baru otomatis aktif. Status dan keterangan dikelola melalui perubahan data.',
        'Data yang tidak valid dilewati dan dilaporkan setelah proses impor.',
    ]">
    <x-form-select name="tahun_ajaran_id" id="import_tahun_ajaran_id" label="Tahun Ajaran Tujuan"
        placeholder="Pilih tahun ajaran" :selected="$selectedTahunAjaranId"
        :options="$tahunAjarans->pluck('tahun', 'id')->all()" required />
</x-modal>
