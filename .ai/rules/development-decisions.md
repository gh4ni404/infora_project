# Referensi Proyek, Lingkup Perubahan, dan Kesederhanaan Implementasi

Aturan ini berlaku saat mengusulkan pengembangan, memperbaiki bug, dan meninjau perubahan INFORA. Ikuti arahan terbaru pengguna sambil mempertahankan tujuan dan keputusan sesi yang masih berlaku.

## 1. Periksa referensi sebelum mengambil keputusan

- Cari dokumen dan implementasi terkait menggunakan `rg`. Baca bagian yang relevan pada `README.md`, `TODO.md`, `detail/README.md`, `detail/TODO.md`, `detail/DESIGN.md`, serta rute, controller, view, dan komponen yang mengerjakan kebutuhan serupa.
- Bedakan fitur yang direncanakan, sudah diimplementasikan, dan sudah disepakati pengguna. Pernyataan bahwa sesuatu berasal dari dokumen harus disertai berkas dan bagian yang benar-benar diperiksa.
- Periksa sumber referensi eksternal sebelum menyebutnya sebagai fakta. Kesamaan dengan aplikasi seperti SIMACCA tidak menentukan struktur INFORA.
- Pertahankan nama modul, menu, dan rute yang sudah disepakati. Penugasan Mengajar berada di **Administrasi → Rombel & Bimbingan → Penugasan Mengajar**, dengan rute menu `rombel.penugasan-mengajar` dan halaman `rombel.penugasan-mengajar.index`. Jangan membuat modul Kurikulum dan Jadwal tambahan untuk menampung fitur tersebut.

## 2. Kerjakan lingkup yang diminta dengan kode langsung

- Cari, baca, dan gunakan komponen, helper, serta alur yang sudah tersedia sebelum membuat implementasi baru. Periksa parameter, kondisi, dan kemampuan sebenarnya; lengkapi mekanisme bersama jika kebutuhan belum tercakup sebelum menambah penanganan khusus di halaman.
- Pilih perubahan terkecil yang menyelesaikan seluruh perilaku yang diminta. Hindari helper, lapisan abstraksi, props, alias, fallback, retry, dan normalisasi tambahan tanpa kebutuhan nyata. Pertahankan validasi bisnis dan kontrol akses yang memang diperlukan.
- Jangan menambah kolom, filter, menu, dependensi, atau fitur lain di luar kebutuhan pengguna.
- Saat pengguna menolak suatu pendekatan, lepaskan pendekatan itu dan periksa kembali tujuan yang masih berlaku. Jangan menggantinya dengan kerumitan serupa atau menghilangkan isi tabel/formulir yang tetap dibutuhkan.
- Lanjutkan pekerjaan yang sudah diizinkan. Klarifikasi hanya informasi yang benar-benar menentukan hasil dan belum tersedia dari sesi atau proyek.

## 3. Selesaikan perilaku bersama pada komponen bersama

- Jika bug berlaku pada halaman-halaman yang memakai komponen yang sama, perbaikannya harus dipusatkan pada komponen tersebut. Jangan menyelesaikannya hanya pada satu halaman atau menyalin pemeriksaan yang sama ke setiap view.
- Untuk tabel, tangani header, sel baris, dan `colspan` baris kosong/ringkasan secara selaras. Periksa variasi markup yang sudah dipakai serta halaman dengan lebih dari satu tabel.
- Pertahankan isi slot dan perilaku toolbar, footer, serta modal yang sudah ada.
- Untuk membuka kembali modal impor setelah validasi gagal, wajib mengikuti [aturan pemeriksaan helper dan pemulihan modal](modal-validation-recovery.md). Identitas formulir asal, pemilihan modal, dan pengujian perilaku diatur di sana.
- **Dilarang mem-parsing dan membangun ulang seluruh HTML slot menggunakan PHP `DOMDocument`, `Dom\HTMLDocument`, atau `XPath` hanya untuk menyembunyikan kolom Aksi.** Gunakan pengecekan Blade dan penanganan tampilan sederhana pada komponen.
- Ikuti [aturan komponen Blade](../../.agents/rules/standard-blade-components-ecosystem.md) dan [katalog komponen](../../docs/COMPONENTS.md).

## 4. Terapkan izin sesuai aksi dan rute aktif

- Gunakan helper izin pengguna dan middleware yang sudah ada sesuai [aturan RBAC](../../.agents/rules/user-centric-rbac-permission-matrix.md) dan [aturan HTTP](http.md). Jangan menganggap izin tambah memberi izin ubah atau hapus.
- Tombol CRUD memakai `<x-crud-button>` dengan aksi yang sesuai. Toggle status merupakan aksi **ubah**, termasuk ketika endpoint memakai metode POST; tombol dan backend harus sama-sama memerlukan izin ubah.
- Untuk pengguna login, kolom **Aksi** pada `<x-data-table>` tampil bila ada izin **tambah, ubah, atau hapus** pada menu/sub-menu rute aktif. Pengguna yang hanya memiliki izin lihat tidak melihat kolom tersebut. Pengecekannya dipusatkan di komponen tabel.
- Visibilitas kolom tidak memberikan izin pada setiap tombol. Tombol tetap mengikuti izin aksinya sendiri, dan permintaan langsung tetap diperiksa backend. Pertahankan bypass super admin melalui helper yang tersedia.

## 5. Template impor mengikuti kebutuhan pengguna

- Kolom database atau formulir yang tersedia tidak otomatis menjadi kolom impor. Pilih hanya kolom yang diperlukan, lalu selaraskan template, contoh, panduan, parser, dan validasinya.
- Template **Mata Pelajaran** hanya memuat **Kode, Nama Mata Pelajaran, Kelompok, Beban Jam (JP), dan Kode Jurusan**. Empat kolom pertama wajib; Kode Jurusan opsional.
- **Singkatan, Status Aktif, dan Keterangan tidak diimpor**, termasuk apabila berkas unggahan masih memuat kolom tersebut.
- Data Mata Pelajaran baru hasil impor otomatis aktif. Pembaruan melalui impor mempertahankan status aktif, singkatan, dan keterangan data lama; status dikelola melalui perubahan data.
- Kode yang sudah ada diperbarui hanya dengan izin ubah. Kode Jurusan kosong mempertahankan jurusan lama. Ikuti [aturan Form Request](../../.agents/rules/form-request-localization-and-attributes.md).

## 6. Verifikasi hasil dan sinkronkan dokumentasi

- Uji perilaku yang berubah dan kegagalan pentingnya dengan pengujian yang relevan. Untuk hak akses, cakup pengguna hanya lihat, masing-masing izin tambahan yang berpengaruh, dan super admin.
- Perubahan tampilan yang dijalankan JavaScript harus menguji logika JavaScript tersebut; asersi bahwa skrip muncul dalam respons PHP saja belum membuktikan kolom tersembunyi atau `colspan` benar.
- Jalankan pengujian melalui `./dev` dan Pint ketika mengubah PHP. Jangan menambah pengujian yang hanya mengulang implementasi atau menjalankan seluruh suite untuk perubahan dokumentasi saja.
- Perbarui dokumentasi sesuai hasil akhir, hapus klaim yang sudah tidak berlaku, dan ikuti [protokol sinkronisasi dokumentasi](../../.agents/rules/project-documentation-sync-protocol.md).
