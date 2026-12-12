<x-modal name="import" id="modalImportMapel" title="Import Mata Pelajaran dari Excel"
    :subtitle="'Unggah data mata pelajaran untuk ' . ($selectedSchool?->name ?? 'sekolah aktif')"
    action="{{ route('master.data-mapel.import') }}" form-id="formImportMapel"
    cancel-btn-id="btnCancelImportMapel" confirm-btn-id="btnSubmitImportMapel"
    template-url="{{ route('master.data-mapel.template') }}" :school-id="$selectedSchoolId"
    :guidelines="[
        'Gunakan template dan hapus baris contoh sebelum mengisi data sekolah.',
        'Kolom wajib: <strong>Kode</strong>, <strong>Nama Mata Pelajaran</strong>, <strong>Kelompok</strong>, dan <strong>Beban Jam (JP)</strong>. Beban jam diisi 1–20 JP.',
        'Kode yang sama pada sekolah ini memperbarui data lama dan memerlukan izin <strong>Ubah</strong>.',
        'Kode Jurusan mengikuti daftar pada lembar <strong>Panduan & Referensi</strong>. Jika kosong saat memperbarui data, jurusan lama dipertahankan.',
        'Data baru otomatis aktif. Status diubah melalui perubahan data mata pelajaran.',
        'Data yang tidak valid dilewati dan dilaporkan setelah proses impor.',
    ]" />
