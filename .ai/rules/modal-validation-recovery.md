---
paths:
  - 'resources/views/**'
  - 'resources/js/infora-modals.js'
---

# Pemeriksaan Helper dan Pemulihan Modal Setelah Validasi

Aturan ini mengatur penggunaan komponen modal dan `InforaModals` di INFORA. Rujukan implementasinya adalah [komponen modal](../../resources/views/components/modal.blade.php), [helper modal](../../resources/js/infora-modals.js), dan [katalog komponen](../../docs/COMPONENTS.md).

## 1. Periksa kemampuan yang tersedia sampai tuntas

- Sebelum menambah penanganan di halaman, baca komponen, helper pendamping, parameter, kondisi pemilihan modal, dan pemanggil yang sudah ada. Menemukan nama fungsi saja belum membuktikan kebutuhan sudah tercakup.
- Jika mekanisme bersama belum mendukung kebutuhan yang diminta, lengkapi komponen atau helper tersebut. Jangan membuat jalur penanganan kedua di halaman sebelum memeriksa cara memperluas mekanisme yang ada.
- Pertahankan API dan perilaku lama yang masih digunakan halaman lain. Verifikasi pemulihan modal tambah dan ubah ketika menambahkan dukungan impor.

## 2. Kenali formulir asal, bukan hanya field yang gagal

- Error pada `file` atau field lain tidak menentukan modal asal. Field yang sama dapat dipakai beberapa formulir, dan impor dapat gagal pada pilihan tahun ajaran meskipun berkasnya valid.
- Preset modal import menyediakan input hidden `_modal_id` secara otomatis. Gunakan penanda generik ini; jangan membuat `_import_mapel`, `_import_kelas`, atau penanda terpisah untuk setiap fitur.
- Nilai `_modal_id` setiap formulir harus selalu ID modalnya sendiri. Metadata asal tidak boleh ditimpa `old()` dari formulir lain. Input data pengguna tetap mengikuti mekanisme pemulihan nilai lama yang sudah ada.
- Setelah validasi gagal, komponen memberi atribut `data-modal-reopen` hanya ketika ada error dan `old('_modal_id')` cocok dengan ID modal tersebut. Modal lain pada halaman yang sama tidak diberi penanda itu.

## 3. Gunakan satu mekanisme pembukaan kembali

- `InforaModals.reopenOnError()` memprioritaskan modal asal yang ditandai komponen. Jika penanda tidak tersedia, pertahankan pemilihan modal edit untuk PUT/PATCH dan modal create untuk metode lainnya.
- Halaman cukup mengatur status validasi dan metode lama, lalu memanggil helper yang sama di dalam `DOMContentLoaded`:

```blade
document.addEventListener('DOMContentLoaded', function () {
    window.hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
    window.errorMethod = @json(old('_method'));
    InforaModals.reopenOnError({ create: 'modalCreateX', edit: 'modalEditX' });
});
```

- Jangan menambahkan blok `@if ($errors->has('file') || old(...))` yang memanggil `InforaModals.open()` khusus impor pada setiap halaman. Jangan mematikan status error global untuk mengalihkan pemulihan ke kode terpisah.
- Tetap gunakan pemanggilan `open()` untuk interaksi normal seperti tombol pengguna; aturan ini khusus pemulihan setelah validasi gagal.

## 4. Uji asal formulir dan perilaku yang tetap berlaku

- Uji halaman dengan beberapa modal impor: error berkas dan error field lain harus menandai hanya modal asal, serta setiap formulir tetap mengirim ID-nya sendiri setelah halaman dipulihkan.
- Saat tidak ada error atau ID asal tidak cocok, komponen tidak memberi penanda pemulihan.
- Uji logika JavaScript bahwa modal impor yang ditandai dibuka tanpa ikut membuka modal tambah. Cakup pula pemulihan create, edit PUT/PATCH, dan kondisi tanpa error.
- Asersi bahwa skrip atau nama helper muncul di HTML belum membuktikan modal yang benar dibuka. Gunakan pengujian perilaku helper dan komponen yang relevan.
- Saat kode JavaScript berubah, jalankan tes terkait dan build melalui `./dev`; sinkronkan dokumentasi sesuai [protokol dokumentasi](../../.agents/rules/project-documentation-sync-protocol.md).
