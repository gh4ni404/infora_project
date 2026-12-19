# 🚀 Rincian Lengkap Fitur Unggulan INFORA
> **Information Network for Organization, Records, dan Accreditation (INFORA)**  
> *"Era Baru Sistem Informasi Sekolah Menengah (SMA, SMK, dan MA) Terpadu dan Siap Akreditasi"*

Dokumen ini memuat spesifikasi teknis mendalam, arsitektur sistem, dan rincian lengkap dari seluruh fitur unggulan platform **INFORA**. Untuk panduan katalog seluruh komponen UI Blade dan contoh penggunaannya, silakan baca **[Panduan Komponen Blade](../docs/COMPONENTS.md)**. Untuk ringkasan umum dan instalasi, kembali ke **[README Utama](../README.md)**.

Untuk pemasangan HTTPS tanpa domain pada VPS, gunakan **[Panduan Pemasangan SSL VPS](docs/PEMASANGAN_SSL_VPS.md)**. Panduan mencakup sertifikat IP Let’s Encrypt, Nginx VPS dan Docker, pembaruan otomatis, serta pemeriksaan dan perawatan setelah pemasangan.

---

## 📚 Daftar Isi Fitur
1. [Manajemen Terpadu SMA, SMK, dan MA](#-1-manajemen-terpadu-sma-smk--ma)
2. [Modul Kemitraan Industri dan PKL (Khusus SMK)](#-2-modul-kemitraan-industri--pkl-khusus-smk)
3. [Automasi Instrumen Akreditasi (BAN-SM / IASP)](#-3-automasi-instrumen-akreditasi-ban-sm--iasp)
4. [API-First Architecture dan Data Bridging](#-4-api-first-architecture--data-bridging)
5. [Mobile-First dan Dedicated Layout System](#-5-mobile-first--dedicated-layout-system)
6. [Modular Development dan Pure JSON Data Response](#-6-modular-development--pure-json-data-response)
7. [Standar Styling: Reusable Global CSS Classes](#-7-standar-styling-reusable-global-css-classes-strict-no-ad-hoc-classes)
8. [Standar Upload Dokumentasi: Base64 dan Naming Convention](#-8-standar-upload-dokumentasi-base64--naming-convention-maks-1mb)
9. [Sistem Navigasi Berbasis Data dan Menu Dasar Bawaan Sistem](#-9-sistem-navigasi-berbasis-data--menu-dasar-bawaan-sistem-bootstrap-baseline)
10. [Prinsip Reduksi Batasan Unik](#-10-prinsip-reduksi-batasan-unik-zero-unique-constraints-on-entity-text-attributes)
11. [Halaman Placeholder "Fitur Dalam Pengembangan" dan Dynamic Navigation Fallback](#-11-halaman-placeholder-fitur-dalam-pengembangan--dynamic-navigation-fallback-zero-dead-links)
12. [Sistem Tata Kelola Menu Akses dan Dynamic Role Templates](#-12-sistem-tata-kelola-menu-akses--dynamic-role-templates-user-centric-granular-permissions)
13. [Sistem Cadangan dan Pemulihan Sistem Lengkap](#-13-sistem-cadangan--pemulihan-sistem-lengkap-full-system-snapshot--server-migration-ready)
14. [Universal Smooth Real-Time Progressive Loading Screen](#-14-universal-smooth-real-time-progressive-loading-screen-windowinforaprogress)
15. [Profil Data Sekolah Tunggal & Kesiapan Bridging](#-15-profil-data-sekolah-tunggal--kesiapan-bridging)
16. [Master Wilayah Administratif Kemendagri](#-16-master-wilayah-administratif-kemendagri-hierarki-4-tingkat)
17. [Tata Letak 3-Tier Docked Footer dan Komponen Paginasi Responsif](#-17-tata-letak-3-tier-docked-footer--komponen-paginasi-responsif-global)
18. [Master Data Jurusan / Konsentrasi Keahlian dan Peminatan](#-18-master-data-jurusan--konsentrasi-keahlian--peminatan-sma-smk--ma)
19. [Konfigurasi Sekolah: Tahun Ajaran dan Manajemen Semester](#-19-konfigurasi-sekolah-tahun-ajaran--manajemen-semester)
20. [Konfigurasi Sekolah: Kalender Akademik Terpadu dan Agenda Kegiatan Multi-Day](#-20-konfigurasi-sekolah-kalender-akademik-terpadu--agenda-kegiatan-multi-day)
21. [Standarisasi Layanan Unggah Gambar Base64 dan Komponen Universal](#-21-standarisasi-layanan-unggah-gambar-base64--komponen-universal-imageuploader--x-image-upload)
22. [Pengendali Matriks Hak Akses Terprogram](#-22-pengendali-matriks-hak-akses-terprogram-permissionmatrix)
23. [Ekosistem Komponen Blade UI dan Kematangan Pengujian](#-23-ekosistem-komponen-blade-ui--kematangan-pengujian-371-tests--1728-assertions)
24. [Modul Client-Side Wilayah Terpadu](#-24-modul-client-side-wilayah-terpadu-inforawilayah)
25. [Master Data Pendidik dan Tenaga Kependidikan (GTK)](#-25-master-data-pendidik-dan-tenaga-kependidikan-gtk-multi-role-jenis_ptk-json)
26. [Pengaturan Profil Pengguna Mandiri dan Keamanan Akun](#-26-pengaturan-profil-pengguna-mandiri-dan-keamanan-akun)
27. [Layanan Universal Spreadsheet dan Fitur Impor / Ekspor Excel Data GTK](#-27-layanan-universal-spreadsheet-dan-fitur-impor--ekspor-excel-data-gtk)
28. [Master Data Tingkatan Kelas](#-28-master-data-tingkatan-kelas-tingkat-x-xi-xii-dan-fase-kurikulum-merdeka)
29. [Master Data Rombongan Belajar (Rombel / Kelas)](#-29-master-data-rombongan-belajar-rombel--kelas)
30. [Master Data Murid (Peserta Didik), Standardisasi Validasi NISM/NISN & UI Validasi Terpadu](#-30-master-data-murid-peserta-didik-standardisasi-validasi-nismnisn--ui-validasi-terpadu)
31. [Pendaftaran Wajah & Absensi Murid Berbasis Face Recognition](#-31-pendaftaran-wajah--absensi-murid-berbasis-face-recognition)
32. [Mode Sekolah Tunggal (`1 Sekolah = 1 Database`), MariaDB Tuning & CLI Operasional](#-32-mode-sekolah-tunggal-1-sekolah--1-database-mariadb-tuning--cli-operasional)
33. [Pelacakan Progres Pengembangan Realtime & Standardisasi Rute `.index`](#-33-pelacakan-progres-pengembangan-realtime--standardisasi-rute-index)
34. [Absensi QR Harian dan Per Jam Pelajaran](#34-absensi-qr-harian-dan-per-jam-pelajaran)
35. [Penugasan Mengajar](#35-penugasan-mengajar)
36. [Import Excel Data Mata Pelajaran](#36-import-excel-data-mata-pelajaran)
37. [Import Excel Data Kelas](#37-import-excel-data-kelas)

---

### 🏫 1. Manajemen Terpadu SMA, SMK, dan MA
- **Struktur Akademik Fleksibel:** Mendukung Peminatan/Fase (SMA), Konsentrasi Keahlian/Jurusan (SMK), serta Program Keagamaan/Peminatan (Madrasah Aliyah - MA).
- **Jurnal Digital KBM Guru:** Catatan materi harian, kendala murid di kelas, dan dokumentasi KBM.
- **Modul Kesiswaan dan Bimbingan Konseling (BK):** Rekap poin pelanggaran tata tertib dan portofolio prestasi murid.

---

### 🏭 2. Modul Kemitraan Industri dan PKL (Khusus SMK)
- **Database DUDI:** Manajemen data mitra Dunia Usaha dan Dunia Industri.
- **Monitoring Magang/PKL:** Penempatan murid, plotting guru pembimbing, dan jurnal digital murid di tempat magang.
- **Tracer Study dan BKK:** Penelusuran keterserapan alumni di dunia kerja.

---

### 🏆 3. Automasi Instrumen Akreditasi (BAN-SM / IASP)
- **Dashboard Kesiapan Akreditasi:** Pemantauan progres pemenuhan 4 komponen mutu (Mutu Lulusan, Pembelajaran, Guru, dan Manajemen).
- **Bank Dokumen Digital:** Penyimpanan terstruktur dokumen SK, RPP/Modul Ajar, sertifikat guru, dan foto kegiatan.
- **Portal Asesor Audit:** Akses khusus bagi tim asesor akreditasi untuk memverifikasi bukti fisik secara terpusat.

---

### 🔌 4. API-First Architecture dan Data Bridging
- **RESTful API Endpoints:** Seluruh modul dirancang terstandarisasi berbasis API untuk kemudahan konsumsi oleh aplikasi mobile, frontend modern, maupun portal pihak ketiga.
- **System Bridging dan Interoperabilitas:** Mendukung jembatan integrasi (*bridging*) dengan ekosistem sistem lain (Dapodik, sistem akademik eksternal, LMS, hingga WhatsApp gateway).
- **Aman dan Terproteksi:** Dilengkapi otorisasi berbasis token (Laravel Sanctum), rate limiting, dan enkripsi payload data.

---

### 📱 5. Mobile-First dan Dedicated Layout System
- **Dedicated Layout Separation:** Memisahkan struktur layout antara tampilan Desktop dan Mobile secara khusus (bukan sekadar responsive CSS hiding biasa), menjaga ukuran DOM tetap ramping dan rendering super cepat.
- **Mobile Experience (App-Like):** Dioptimalkan untuk genggaman ponsel pintar dengan navigasi bawah (*bottom bar navigation*), gesture sentuhan yang intuitif, serta akses cepat untuk pengisian jurnal guru dan cek portofolio murid.
- **Desktop Power-Dashboard:** Antarmuka layar lebar untuk produktivitas staf tata usaha dan pimpinan sekolah, dilengkapi navigasi sidebar fleksibel, tabel analitik bervolume besar, serta panel dokumen akreditasi.

---

### 📦 6. Modular Development dan Pure JSON Data Response
- **Pengembangan Berbasis Modul (Modular Architecture):** Kode disusun secara modular per domain fitur (Akademik, Kesiswaan, Vokasi/PKL, Akreditasi, dan Integrasi Bridging) sehingga setiap modul mandiri, mudah dirawat, dan terisolasi (*high cohesion, low coupling*).
- **Pure JSON Response (Menghindari Response HTML):** Seluruh endpoint dan interaksi data menggunakan format **JSON murni** (`Content-Type: application/json`). Aplikasi secara ketat **menghindari pengembalian format HTML (HTML partials/fragments)** pada respons data, memastikan batas yang tegas antara data provider dan presentation layer.

---

### 🎨 7. Standar Styling: Reusable Global CSS Classes (Strict No Ad-Hoc Classes)
- **Nuansa Terang, Halus dan Ramah Sivitas (Bright, Smooth dan Clean):** Antarmuka dirancang dengan latar kanvas sejuk (`#F8FAFC`), permukaan kartu putih bersih (`#FFFFFF`), teks berkontras tinggi (`#0F172A`) yang mudah dibaca guru dan murid, serta aksen biru inspiratif (`#0284C7` dan `#2563EB`).
- **Reusable Global Classes (Dilarang Keras Class Khusus/Ad-hoc):** Dilarang keras membuat class CSS khusus sekali pakai (*one-off / page-specific classes*) yang hanya dipakai pada elemen atau halaman tertentu. Seluruh styling antarmuka wajib memanfaatkan sistem class global yang bersifat dapat digunakan kembali (*reusable design tokens dan utilities*).
- **Sistem Komponen UI Universal Terpusat:** Menyediakan sistem komponen siap pakai seperti Dropdown universal (`.dropdown`, `.dropdown-menu`, `.dropdown-item`), Kartu Pengguna (`.user-card-button`, `.user-avatar-circle`), serta Modal Dialog (`.modal-backdrop`, `.modal-dialog`).
- **Tanpa Inline Style (`style="..."`):** Dilarang keras menggunakan *inline style* langsung pada tag HTML untuk menjamin kebersihan kode (*clean markup*), kemudahan *maintenance*, dan konsistensi visual lintas halaman.
- **Tanpa Tag `<style>` pada View/Komponen:** Jika memerlukan UI kustom, seluruh definisi CSS wajib ditempatkan sebagai class reusable pada berkas stylesheet global (`resources/css/`), tanpa pernah menyisipkan tag `<style>` di dalam template Blade.

---

### 📸 8. Standar Upload Dokumentasi: Base64 dan Naming Convention (Maks. 1MB)
- **Format Upload Base64:** Seluruh pengunggahan foto dokumentasi (kegiatan KBM, berkas bukti akreditasi, sertifikat murid, dan jurnal PKL) wajib menggunakan format string **Base64** di dalam payload request JSON, selaras dengan arsitektur *Pure JSON*.
- **Batasan Ukuran Maksimal 1MB:** Ukuran payload foto per berkas dibatasi maksimal **1MB** untuk menjaga efisiensi bandwidth dan responsivitas API.
- **Preservasi Kualitas Gambar:** Wajib menerapkan optimasi/kompresi cerdas sebelum konversi base64 sehingga ukuran berkas tetap di bawah 1MB tanpa mengorbankan ketajaman resolusi, keterbacaan teks dokumen, maupun fidelitas visual foto.
- **Pola Penamaan File Semantik (Naming Convention):** Berkas hasil upload wajib dinamai secara otomatis mengikuti pola terstandarisasi:
  ```text
  {modul}_u{user_id}_{YYYYMMDD_His}_{random_8char}.{ekstensi}
  ```
  *(Contoh: `kbm_u7_20260905_143022_a7b9c1d2.webp`, `pkl_u142_20260905_152011_3c4d5e6f.webp`, `akr_u3_20260905_110545_f83e2a1b.pdf`)*. Format ini menjamin berkas bebas tabrakan nama (*collision-proof*), aman, serta dapat diaudit dan ditelusuri kepemilikannya secara instan.

---

### 🗂️ 9. Sistem Navigasi Berbasis Data dan Menu Dasar Bawaan Sistem (Bootstrap Baseline)
- **Hierarki Navigasi Dinamis (Modul ➔ Menu ➔ Sub-Menu):** Seluruh navigasi sidebar tidak lagi di-hardcode secara statis di template Blade, melainkan terstruktur secara dinamis di basis data.
- **Menu Dasar Bawaan Sistem (Bootstrap Baseline):** Sistem diawali dengan menu dasar bawaan/seeded di bawah modul "Pengaturan Sistem" (**Modul**, **Menu**, **Sub-Menu**, dan **Backup dan Restore**). Menu-menu inilah yang menjadi pintu gerbang utama untuk mengelola navigasi serta memulihkan data sistem lama secara instan saat pertama kali instalasi baru dijalankan (`./dev fresh`).
- **Pemisah Modul Classic Minimalist:** Label modul berfungsi sebagai pemisah kategori yang rapi dan elegan (`.menu-category-label` dengan garis pembatas tipis atas dan tipografi uppercase) tanpa memerlukan ikon modul yang berlebihan.
- **Seksi Pengguna dan Dropup Popover di Sidebar Footer:** Profil akun pengguna dan aksi logout ditempatkan di bagian bawah sidebar (`.sidebar-footer`) menggunakan kartu interaktif (`.user-card-button`) yang memunculkan popover menu melayang ke atas (*dropup*) berisi Pengaturan Profile, Ubah Password, Bantuan, dan Keluar.
- **Interaktivitas Sidebar Modern dan Anchored Transition:**
  - View Composer `SidebarComposer` dengan *eager loading*, *caching versioning*, dan *safeguard* tabel.
  - Dropdown accordion sub-menu dengan rotasi ikon panah 180°, penutupan mulus saat ciut, dan `flex-shrink: 0` pada nav items untuk mencegah pemerasan teks.
  - Penataan penjangkaran simetris (*Anchored Symmetrical Transition*): Posisi avatar (17px margin) dan seluruh ikon menu (26px margin) terkunci presisi tanpa pergeseran horizontal (0px horizontal jump) baik saat terbuka (260px) maupun ciut (72px), menghilangkan efek *auto-centering* atau lompatan visual saat animasi berjalan.
  - Tombol Pencarian pada Mode Ciut: Kotak pencarian otomatis bertransformasi menjadi tombol ikon 40px yang elegan di atas Dashboard saat sidebar diciutkan; mengkliknya akan langsung membuka sidebar dan memfokuskan input pencarian.
  - Pencarian menu real-time multi-level (modul, menu, sub-menu) dengan auto-expand parent group dan shortcut global `Ctrl+K`.
- **Otomatisasi Urutan Tampil Mulai 1 dan Dual Field Nama Rute Sub-Menu:**
  - Nilai default urutan (`order`) pada migrasi modul, menu, dan sub-menu dimulai dari 1 (menggantikan default 0).
  - Helper method `nextOrder()` pada model `Module`, `Menu`, dan `SubMenu` menghitung nomor urut selanjutnya secara otomatis untuk formulir tambah data.
  - Input dual-field nama rute pada formulir sub-menu (tampilan visual prefix rute menu induk terkunci + input sub-rute mandiri) guna menjamin konsistensi penamaan rute hierarkis.
- **Katalog Ikon Terkurasi dan Penambahan Kategori Wilayah dan Data:**
  - Visual Icon Picker (`<x-icon-picker>`) dan komponen SVG `<x-icon>` diperluas dengan ikon kategori Wilayah (`map`, `map-pin`, `landmark`, `building`, `building-2`, `globe`) dan kategori Data (`table`, dll.) berbasis Lucide Icons 100% free open-source.
- **Otomatisasi Kapitalisasi Teks Dua Lapis (Dual-Layer Text Transformation):**
  - **Nama Modul:** Selalu diformat **HURUF KAPITAL SEMUA (UPPERCASE)** secara otomatis saat diketik (`data-transform="uppercase"`) dan dijamin oleh Eloquent Attribute Mutator saat disimpan ke basis data (contoh: `NAVIGASI UTAMA`, `PENGATURAN SISTEM`).
  - **Nama Menu dan Sub-Menu:** Selalu diformat **Capitalize Each Word (Title Case)** dengan pemeliharaan cerdas akronim standar pendidikan dan teknologi (`SMK`, `SMA`, `SIM`, `PKL`, `KBM`, `GTK`, `BAN-SM`, `RPP`, `IT`, `TU`, `ID`, dll.) baik di sisi frontend maupun Model backend (contoh: `Dashboard`, `Sistem`, `Jurnal KBM`, `Rekam Jejak PKL SMK`, `Sub-Menu`). Pengguna cukup mengetik huruf kecil biasa, sistem otomatis memformatnya dengan rapi dan konsisten.

---

### 🛡️ 10. Prinsip Reduksi Batasan Unik (Zero 'unique' Constraints on Entity Text Attributes)
- **Rasionalisasi:** Penggunaan constraint `unique` pada kolom teks (seperti nama modul, nama menu, slug, atau route) dihindari dalam skema database maupun layer validasi Form Request. Pendekatan ini dipilih untuk mencegah kerumitan implementasi dan berbagai *edge cases* validasi CRUD (misalnya: konflik saat pembaruan data tanpa mengubah nama, isu duplikasi nama pada modul yang berbeda, atau rute bersyarat).
- **Integritas Berbasis Primary Key ID:** Seluruh identitas entitas dan relasi hierarki murni mengandalkan **Primary Key ID (Auto-Increment)** dan **Foreign Key dengan Cascade Delete**. Validasi berfokus pada tipe data, kelengkapan (*presence*), dan keberadaan relasi (*exists*), sehingga pengalaman pengelolaan data menjadi jauh lebih sederhana, fleksibel, dan minim galat operasional.

---

### 🚧 11. Halaman Placeholder "Fitur Dalam Pengembangan" dan Dynamic Navigation Fallback (Zero Dead Links)
- **Eliminasi Tautan Mati (`href="#"`):** Seluruh item menu dan sub-menu yang dibuat oleh Super Admin namun belum memiliki rute implementasi aktif di `routes/web.php` tidak lagi menjadi link mati yang tidak responsif.
- **Dynamic Fallback Otomatis:** Model `Menu` dan `SubMenu` secara otomatis mengarahkan klik navigasi ke rute terpusat `/system/under-development?type={menu|submenu}&id={id}`.
- **Halaman Antarmuka Profesional dan Informatif:** Menyajikan halaman bertema Infora yang elegan dengan breadcrumb hierarki navigasi (`MODUL ➔ MENU ➔ SUB-MENU`), status visibilitas, dan kartu detail entitas.
- **Blueprint dan Scaffolding Developer:** Menampilkan panduan instan bagi pengembang untuk mengaktifkan fitur tersebut, mencakup contoh baris kode registrasi di `routes/web.php` dan perintah CLI `./dev artisan make:controller ...`.
- **Preservasi Status Aktif Sidebar:** Saat berada di halaman placeholder, accordion menu induk tetap terbuka dan item sub-menu bersangkutan disorot aktif secara visual.

---

### 🔐 12. Sistem Tata Kelola Menu Akses dan Dynamic Role Templates (User-Centric Granular Permissions)
- **Otorisasi Berbasis Pengguna (User-Centric):** Setiap akun pengguna (Guru, Staf TU, Murid) dapat dikonfigurasi hak akses navigasinya secara independen tanpa dibatasi satu role kaku.
- **Wewenang Aksi Granular (Lihat, Tambah, Ubah, Hapus):** Hak akses diatur mendalam per-menu dan sub-menu dengan 4 pilar izin: **Lihat** (tampil di sidebar dan buka halaman), **Tambah** (buat data), **Ubah** (edit data), dan **Hapus** (delete data).
- **Template Peran Dinamis (Dikelola Super Admin):** Menyediakan sistem template peran bawaan (Guru Pengajar, Wali Kelas, Wakasek Kurikulum, Wakasek Kesiswaan, Staf TU, Murid Reguler, Murid PKL) yang menu standarnya dapat diubah dan disesuaikan oleh Super Admin kapan saja di tab *Template Peran Sistem*.
- **Penerapan Template Cepat (1-Click Preset):** Saat mengatur akun guru atau murid, Super Admin cukup memilih template peran untuk mengisi seluruh centang izin secara instan dalam 1 detik, lalu dapat menambah/mengurangi izin secara personal.
- **Dukungan Filter Peran Staf & Aktivasi Cepat Akun Nonaktif:** Tab filter peran dilengkapi opsi `staf` (Tendik), kolom status akun (`badge-success` / `badge-neutral`), serta tombol aktivasi akun nonaktif langsung dari baris tabel (`PATCH /sistem/user/{user}/activate`).
- **Standardisasi Ekosistem Komponen UI Blade:** Antarmuka tabel dan tab navigasi dimigrasikan sepenuhnya menggunakan komponen resmi `<x-page-header>`, `<x-tab-pills>`, `<x-tab-pill>`, `<x-data-table>`, dan `<x-pagination-summary>` bebas raw markup bespoke table.
- **Filtering Dinamis pada Sidebar (`SidebarComposer`):** Sidebar hanya menampilkan modul, menu, dan sub-menu yang diizinkan (`can_view = true`) untuk pengguna yang sedang login. Akun `super_admin` secara permanen mempertahankan akses penuh (*root bypass*).
- **Akses Rute Resmi:** Tersedia di URL `/sistem/user` dengan nama rute `sistem.user`.

---

### 💾 13. Sistem Cadangan dan Pemulihan Sistem Lengkap (Full System Snapshot dan Server Migration Ready)
- **Snapshot Portabel Satu-Klik (.zip):** Mengekspor seluruh struktur skema basis data (`database.sql`) dan seluruh berkas/gambar unggahan pengguna (`storage/app/public/`) ke dalam satu arsip ZIP mandiri berformat standar yang dilengkapi `manifest.json`.
- **Mesin Mandiri Pure Native PHP/PDO dan ZipArchive:** Dirancang tanpa ketergantungan paket berat pihak ketiga, menjamin kompatibilitas tinggi lintas platform (Docker, server staging, dan hosting produksi) dengan proteksi penanganan foreign keys otomatis.
- **Pengecekan dan Reparasi Cerdas Symlink (*Zero Broken Images / Anti-404*):** Saat proses restore di server baru, sistem memeriksa validitas symlink `public/storage`; jika sudah terhubung sehat ke path target lokal maka dilanjutkan langsung, dan jika belum ada atau rusak/putus (*broken link* dari server lama), sistem otomatis membuat ulang symlink (`Artisan::call('storage:link')`).
- **Tata Kelola Arsip dan Unduhan Lokal:** Memantau daftar berkas cadangan tersimpan, kapasitas penyimpanan yang terpakai, serta menyediakan tombol unduh aman ke komputer lokal maupun penghapusan berkas dengan sanitasi *anti-directory traversal*.
- **Pemulihan Fleksibel (*Full ZIP dan SQL Dump*):** Mendukung pemulihan dari berkas cadangan di server maupun dari unggahan berkas eksternal hingga 250 MB via formulir unggah.
- **Protokol Keamanan Ketat (*Danger Confirmation Modal*):** Mengingat proses pemulihan bersifat destruktif terhadap data aktif, sistem memproteksi aksi restore dengan dialog modal interaktif yang mewajibkan pengetikan kata kunci verifikasi `"PULIHKAN"` sebelum tombol eksekusi terbuka.
- **Akses Rute Mandiri:** Berada pada URL `/backup-restore` dengan nama rute `backup-restore` (sesuai nama rute pada menu mandiri sistem).

---

### ⚡ 14. Universal Smooth Real-Time Progressive Loading Screen (`window.InforaProgress`)
- **Indikator Global Lintas Modul:** Mesin indikator loading universal yang dapat dipanggil oleh seluruh modul dan fitur aplikasi (impor murid, ekspor laporan, kalkulasi akreditasi, backup dan restore, dll.) via API JavaScript global `window.InforaProgress`.
- **Desain Minimalis dan Tanpa Elemen Kaku:** Menggantikan tampilan kaku dan teknis dengan kartu melayang modern berbalut *backdrop blur*, *ambient status orb* berdenyut lembut, judul aktivitas dinamis, serta bar progres ramping (*sleek pill bar*) 9px.
- **Animasi Sangat Halus (*Buttery Smooth Motion dan Gradient Shimmer*):** Bar progres dilengkapi sapuan gradien bercahaya Royal Blue (`#2563EB`) ke Cyan (`#06B6D4`) yang mengalir kontinu (`@keyframes progressGradientShimmer`), transisi pergerakan kurva `cubic-bezier(0.25, 1, 0.5, 1)`, serta interpolasi persentase mulus dengan `requestAnimationFrame`.
- **Dukungan Streaming SSE Terintegrasi:** Dilengkapi pembaca stream *Server-Sent Events* (`InforaProgress.stream(url, formData)`) untuk menyajikan progres riil langsung dari backend secara otomatis.
- **100% Bebas Inline Styles dan Bebas Tag `<style>`:** Seluruh styling visual terpusat di `resources/css/app.css` tanpa satupun atribut `style="..."`.

---

### 🏫 15. Profil Data Sekolah Tunggal & Kesiapan Bridging
- **Profil Sekolah Tunggal (SMA, SMK, dan MA):** Mengelola 1 profil sekolah aktif per database (`1 Sekolah = 1 Database`) dengan atribut lengkap: identitas resmi (Nama Sekolah, NPSN, NSS, Jenjang Sekolah SMA/SMK/MA, Status Negeri/Swasta, Akreditasi A/B/C/Belum), alamat komprehensif, kontak, pimpinan sekolah dan NIP, serta yayasan naungan.
- **Migrasi Penuh ke Ekosistem Blade Components:** Seluruh tampilan antarmuka dan modal edit menggunakan komponen UI standar (`<x-page-header>`, `<x-form-input>`, `<x-form-select>`, `<x-image-upload>`, `<x-modal>`, dan `<x-empty-state>`).
- **Integrasi Layanan Mandiri `ImageUploader`:** Proses penyimpanan logo Base64 ditangani oleh class service terpusat `App\Support\ImageUploader` yang menjamin standardisasi nama berkas semantik: `sekolah_u{user_id}_{timestamp}_{random8}.{ext}` dan pembersihan aman berkas fisik lama.
- **Arsitektur Modal Edit Modular (`edit.blade.php`):** Formulir ubah (*edit*) beroperasi secara interaktif via dialog modal (`#modalEditSchool`) langsung di halaman profil tanpa reload halaman, dilengkapi sinkronisasi akun administrator (`syncSingleAdmin`). *(Catatan: Rencana dukungan multi-sekolah dipindahkan ke [RENCANA_PENGEMBANGAN_LANJUT.md](RENCANA_PENGEMBANGAN_LANJUT.md).)*
- **Kesiapan Bridging Ekosistem Dapodik:** Kolom `npsn` di-index secara optimal sebagai kunci unik alternatif (*secondary natural key*) untuk integrasi API bridging ekosistem nasional pada fase lanjutan, tanpa mengunci constraint unik kaku pada level DBMS sesuai prinsip reduksi batasan teks unik.
- **Akses Rute Resmi:** Dikelola pada rute `/master/data-sekolah` (`master.data-sekolah.index`, `edit`, `update`, `sync-single-admin`) di bawah modul Administrasi ➔ Master ➔ Data Sekolah.
- **Hapus Permanen:** Menu **Hapus Data Sekolah** pada `/system/delete-schools` (`system.delete-schools.index`) hanya dapat digunakan Super Admin. Konfirmasi `HAPUS` menghapus profil, seluruh akun sekolah, data akademik, jadwal dan sesi pelajaran, absensi, data wajah/QR, sesi login, token pemulihan kata sandi, serta berkas unggahan terkait, termasuk data nonaktif dan murid yang dihapus sementara. Relasi dibersihkan berurutan dalam transaksi database; berkas dihapus setelah seluruh penghapusan SQL berhasil dan sebelum commit. Jika pembersihan berkas gagal, database dibatalkan sehingga penghapusan dapat dicoba kembali; berkas yang sudah dihapus tidak dipulihkan oleh transaksi. Data wilayah, referensi, navigasi, template hak akses, serta akun yang tidak terikat sekolah tetap tersedia. Diuji melalui [DeleteSchoolTest.php](../tests/Feature/System/DeleteSchoolTest.php).

---

### 🗺️ 16. Master Wilayah Administratif Kemendagri (Hierarki 4 Tingkat)
- **Kewajiban Standar Resmi Kemendagri (Bukan BPS):** Seluruh kode wilayah administratif dalam platform INFORA wajib menggunakan standar resmi Kementerian Dalam Negeri RI dalam format string numerik murni tanpa tanda titik (Provinsi 2 digit misal `73`, Kabupaten/Kota 4 digit misal `7308`, Kecamatan 6/7 digit misal `730801`, Kelurahan/Desa 10 digit misal `7308011001`). Secara ketat menolak kode wilayah statistik BPS (Wilkerstat) yang memiliki ketidakcocokan signifikan pada level kabupaten/kota (misal: Kab. Bone Kemendagri = `7308`, BPS = `7311`). Pedoman resmi dicatat dalam `.agents/rules/regional-codes-standard.md`.
- **Relasi Berjenjang 4 Tingkat dan Integritas Relasional:**
  - Struktur hierarki berjenjang (`Provinsi` ➔ `Kabupaten` ➔ `Kecamatan` ➔ `Kelurahan/Desa`) dengan relasi *has-many-through* dan relasi langsung ke entitas sekolah (`sekolah()`).
  - Mutator Title Case otomatis (`TextFormatter::titleCase()`) pada nama wilayah, mutator UPPERCASE pada singkatan provinsi, dan scope query `aktif()`.
  - Proteksi integritas relasi: data kelurahan/desa yang masih terhubung dengan registri data sekolah diproteksi dari penghapusan (*restricted deletion guard*).
- **Filter Cascading Dinamis 3 Tingkat:** Antarmuka pencarian dan formulir modal dilengkapi filter dropdown cascading reaktif (pilih Provinsi ➔ memuat Kabupaten terkait ➔ memuat Kecamatan terkait) tanpa reload halaman.
- **Arsitektur Modal Dialog CRUD Modular:** Formulir tambah (`create.blade.php`) dan ubah (`edit.blade.php`) terstandarisasi sebagai komponen modal modular yang di-include pada `index.blade.php`, dilengkapi sticky header scroll tabel (`.table-responsive-scroll`) dan paginasi responsif.
- **Dataset Baseline Resmi Kemendagri (Seeder):**
  - 38 Provinsi se-Indonesia (`ProvinsiSeeder`).
  - 24 Kabupaten/Kota se-Sulawesi Selatan dan kota-kota percontohan nasional (`KabupatenSeeder`).
  - 27 Kecamatan se-Kabupaten Bone (`KecamatanSeeder`).
  - 372 Kelurahan dan Desa se-Kabupaten Bone (`KelurahanSeeder`).
- **Akses Rute Resmi:**
  - Provinsi: `/wilayah/provinsi` (`wilayah.provinsi.*`)
  - Kabupaten: `/wilayah/kabupaten` (`wilayah.kabupaten.*`)
  - Kecamatan: `/wilayah/kecamatan` (`wilayah.kecamatan.*`)
  - Kelurahan: `/wilayah/kelurahan` (`wilayah.kelurahan.*`)

---

### 📐 17. Tata Letak 3-Tier Docked Footer dan Komponen Paginasi Responsif Global
- **Arsitektur Antarmuka 3-Tier (Docked Footer dan Internal Scroll):**
  - Membagi tata letak aplikasi menjadi 3 zona fungsional: Topbar (*header*) tetap di bagian atas, footer docked (*docked bottom dock*) permanen di bawah viewport layar, serta scrolling vertikal independen pada area konten utama (`.app-content`) dan navigasi sidebar (`.sidebar-content`).
  - Menghilangkan *double scrollbar* pada jendela browser dan memastikan seluruh tombol aksi serta footer sistem selalu berada dalam jangkauan pandang pengguna.
  - Penguncian `flex-shrink: 0` pada elemen navigasi sidebar dan penghalusan kurva transisi accordion menu dengan *cubic-bezier* serta auto-scroll cerdas.
- **Komponen Paginasi Responsif Global (`<x-pagination>`):**
  - Komponen universal di `resources/views/components/pagination.blade.php` yang didaftarkan secara global pada `AppServiceProvider` via `Paginator::defaultView('components.pagination')`.
  - Menyajikan badge informasi rentang data, tautan nomor halaman yang rapi, dan tombol navigasi mobile-friendly yang tidak rusak pada resolusi sempit.
- **Toolbar Tabel Responsif dan Sticky Header Scroll:**
  - Penataan toolbar tabel (`.table-toolbar-responsive`) yang fleksibel membungkus search box, filter dropdown, dan tombol tambah data di berbagai ukuran layar.
  - Wadah tabel data dengan modifier `.table-responsive-scroll` dengan adaptasi ketinggian responsif terhadap tinggi layar (`calc(100vh - 360px)` / flex container) dan sticky header `th`, menjaga label kolom tetap terlihat saat pengguna menelusuri data tabel panjang.

---

### 🎓 18. Master Data Jurusan / Konsentrasi Keahlian dan Peminatan (SMA, SMK, dan MA)
- **Cakupan Multi-Jenjang (SMA, SMK, dan MA):**
  - **SMK:** Konsentrasi Keahlian / Program Keahlian vokasi (contoh: Rekayasa Perangkat Lunak, Teknik Komputer dan Jaringan, Akuntansi).
  - **SMA:** Peminatan / Fase Kurikulum Merdeka (contoh: Peminatan MIPA, IPS, Bahasa).
  - **MA:** Program Peminatan Madrasah Aliyah (contoh: Ilmu-Ilmu Keagamaan / IIK, MIPA, IPS).
- **Isolasi Data Berbasis Unit Sekolah (`school_id`):** Data jurusan terhubung langsung dengan unit sekolah aktif (`school_id`) untuk menjaga konsistensi relasional.
- **Standardisasi Rute Resource dan Aksi Cepat:**
  - Terdaftar di bawah URL `/master/data-jurusan` (`master.data-jurusan.*`).
  - Menyediakan endpoint 1-klik untuk beralih status: `POST /master/data-jurusan/{jurusan}/toggle-status`.
- **Integrasi Modal Interaktif `InforaModals`:**
  - Modal tambah (`modalCreateJurusan`), modal edit (`modalEditJurusan`), dan modal konfirmasi hapus (`modalDeleteJurusan`) beroperasi mulus di atas tabel data tanpa reload halaman.
- **Automated Test Suite:** Diverifikasi melalui feature test lengkap di [`tests/Feature/JurusanTest.php`](../tests/Feature/JurusanTest.php).

---

### 📅 19. Konfigurasi Sekolah: Tahun Ajaran dan Manajemen Semester
- **Pengelolaan Entitas Induk Tahun Ajaran (`TahunAjaran`):**
  - Mengelola siklus kalender pendidikan tahunan (contoh: `2026/2027`) dengan nama, tanggal mulai, tanggal selesai, dan status aktif.
  - Opsi aktivasi 1-klik yang secara otomatis mengelola status aktif tahun ajaran lain agar tidak tumpang tindih.
- **Sub-Entitas Semester Berjenjang (`Semester`):**
  - Mengelola semester Ganjil dan Genap di bawah tahun ajaran induk terkait.
  - Rentang tanggal pelaksanaan semester (`tanggal_mulai` dan `tanggal_selesai`).
  - Endpoint aktivasi semester: `POST /konfigurasi-sekolah/tahun-ajaran/{tahunAjaran}/semester/{semester}/activate`.
- **Arsitektur Modal Dialog Terintegrasi:**
  - Dilengkapi komponen modal terpisah: `modal-tahun-ajaran.blade.php` dan `modal-semester.blade.php` yang dikontrol oleh `InforaModals`.
- **Akses Rute Resmi:** Dikelola pada rute `/konfigurasi-sekolah/tahun-ajaran` (`konfigurasi-sekolah.tahun-ajaran.*`).
- **Automated Test Suite:** Diverifikasi penuh oleh [`tests/Feature/TahunAjaranTest.php`](../tests/Feature/TahunAjaranTest.php).

---

### 📆 20. Konfigurasi Sekolah: Kalender Akademik Terpadu dan Agenda Kegiatan Multi-Day
- **Tampilan Ganda via Komponen Aksesibel `<x-tab-pills>`:**
  1. **Tampilan Kalender Bulanan Interaktif (*Interactive Monthly Grid View*):** Kotak hari kalender lengkap dengan penanda hari ini (*today badge*), navigasi bulan sebelumnya/berikutnya, serta strip warna agenda yang adaptif.
  2. **Tampilan Tabel Daftar Agenda (*Tabular Agenda View*):** Tabel pencarian cepat seluruh kegiatan dengan filter kategori dan aksi langsung (edit dan hapus).
- **Rentang Kegiatan Multi-Hari (*Multi-Day Event Spanning*):**
  - Mendukung agenda yang berlangsung beberapa hari (tanggal mulai s.d. tanggal selesai) dengan kalkulasi otomatis badge durasi hari (*"3 hari"*).
- **Kategori dan Pewarnaan Agenda Terstandarisasi:**
  - Kategori bawaan: Libur Nasional/Keagamaan (merah), Penilaian dan Ujian (oranye), Kegiatan Belajar Mengajar (biru), Ekstrakurikuler/Lomba (hijau), dan Rapat Dinas (ungu).
- **Feed Data Asinkron dan Rute Resmi:**
  - Rute indeks: `/konfigurasi-sekolah/kalender-akademik` (`konfigurasi-sekolah.kalender-akademik.*`).
  - Endpoint JSON: `GET /konfigurasi-sekolah/kalender-akademik/events` untuk memuat acara kalender secara asinkron berdasarkan unit sekolah yang aktif.
- **Automated Test Suite:** Diuji secara mendalam pada [`tests/Feature/KalenderAkademikTest.php`](../tests/Feature/KalenderAkademikTest.php).

---

### 📸 21. Standarisasi Layanan Unggah Gambar Base64 dan Komponen Universal (`ImageUploader` dan `<x-image-upload>`)
- **Service Mandiri Native PHP `App\Support\ImageUploader`:**
  - Memisahkan logika pengolahan gambar dari controller ke service terpusat tanpa dependensi library pihak ketiga.
  - Memvalidasi tipe MIME gambar yang didukung (`png`, `jpg`, `jpeg`, `webp`, `gif`, `svg`).
  - Menerapkan batasan ketat ukuran gambar maks. **1MB** (`DEFAULT_MAX_BYTES = 1048576`).
  - Menghasilkan nama berkas semantik terstandarisasi anti-bentrok:
    ```text
    {modul}_u{user_id}_{YYYYMMDD_His}_{random_8char}.{ekstensi}
    ```
  - Metode penghapusan berkas fisik aman dari storage: `ImageUploader::delete($path)`.
- **Komponen Blade Universal `<x-image-upload>`:**
  - Menghadirkan dropzone modern dengan live base64 conversion di browser pengguna via FileReader API.
  - Pratinjau instan foto yang dapat disesuaikan bentuknya (`circle` untuk avatar/profil atau `rounded` untuk logo instansi).
  - Penanganan flag pembersihan/penghapusan foto (`removeName`) secara otomatis.
- **Controller JavaScript `window.ImageUpload`:**
  - Mendukung pemanggilan terprogram via `ImageUpload.getInstance(id)` untuk `setPreview(url)`, `clear()`, dan pendengar event `image-upload:change`.
- **Unit Testing:** Diuji komprehensif di [`tests/Unit/ImageUploaderTest.php`](../tests/Unit/ImageUploaderTest.php).

---

### 🔐 22. Pengendali Matriks Hak Akses Terprogram (`PermissionMatrix`)
- **Modul Client-Side Mandiri (`resources/js/permission-matrix.js`):**
  - Mengelola interaksi kompleks pada tabel matriks perizinan navigasi sistem (Role-Based Access Control / RBAC) di halaman Hak Akses Pengguna dan Template Peran.
- **Logika Otomatis dan Dependensi Terjaga:**
  - **View vs Action Dependency:** Ketika izin *Lihat* (`can_view`) dinonaktifkan, seluruh aksi CRUD (`create`, `edit`, `delete`) pada baris terkait otomatis di-uncheck dan dinonaktifkan (*disabled*). Sebaliknya, memilih salah satu aksi CRUD otomatis mencentang izin *Lihat*.
  - **Sinkronisasi Hirarki Menu:** Mengaktifkan izin *Lihat* pada sub-menu secara otomatis mencentang izin *Lihat* pada menu induk di atasnya.
- **Toolbar Aksi Cepat:**
  - Tombol aksi masal: *Centang Semua Lihat*, *Centang Semua CRUD*, *Kosongkan Semua*, serta *Toggle per Modul*.
- **Auto-Initialization:** Menginisialisasi otomatis pada container yang memiliki class `.matrix-table` atau atribut terkait.

---

### 🧪 23. Ekosistem Komponen Blade UI dan Kematangan Pengujian (445 Tests dan 2.053 Assertions)
- **27 Anonymous Blade Components Universal:**
  - Tersedia di `resources/views/components/` dan terdokumentasi lengkap di [`docs/COMPONENTS.md`](../docs/COMPONENTS.md).
  - Meliputi: form inputs, form select dengan rendering opsi otomatis, searchable select bertingkat, drag-and-drop document upload `<x-file-upload>`, tab-pills aksesibel, data table dengan search toolbar terintegrasi, tombol aksi terotorisasi `<x-crud-button>`, modal dialog flexbox, indikator progres global, universal avatar `<x-avatar>`, dan pesan galat terstandarisasi `<x-form-error>`.
- **Pembersihan Kelas Kolom Legacy dan Zero Inline Styles:**
  - Seluruh view pada modul sistem, wilayah administratif, master data, dan konfigurasi sekolah telah dibersihkan dari inline style dan class kolom legacy, menghasilkan antarmuka yang seragam dan performa render yang cepat.
- **445 Automated Tests Lolos 100%:**
  - Rangkaian pengujian Pest mencakup seluruh alur sistem: autentikasi, otorisasi RBAC, operasi CRUD, validasi data, mutator, format nama file, integrasi modal JavaScript, dan rendering komponen Blade, dengan total **445 tests dan 2.053 assertions lulus tanpa kendala**.

---

### 🗺️ 24. Modul Client-Side Wilayah Terpadu (`InforaWilayah`)
- **Modul Client-Side Mandiri (`resources/js/infora-wilayah.js`):**
  - Mengelola integrasi *cascading dropdown* wilayah administratif Indonesia 4 tingkat (Provinsi ➔ Kabupaten/Kota ➔ Kecamatan ➔ Kelurahan/Desa ➔ Kode Pos) secara otomatis dan bebas boilerplate.
- **In-Memory Caching Cerdas:**
  - Menyimpan cache hasil request data wilayah di memory browser untuk meminimalkan beban jaringan server dan memberikan transisi instan saat beralih antar modal.
- **Otomasi Cascading Event Binder (`bindCascade`):**
  - Otomatis mereset dan menonaktifkan dropdown anak saat dropdown induk berubah/dikosongkan.
  - Mengontrol animasi loading spinner (`setLoading(true)`).
  - Menyinkronkan nilai input teks legacy (`city`, `district`, `village`) serta auto-fill kode pos saat kelurahan dipilih.
- **Populasi Berantai Asinkron (`populateCascade`) dan Pemulihan Validasi (`restoreOnError`):**
  - Mengisi rangkaian dropdown bertingkat pada modal edit secara asinkron tanpa *nested callback*.
  - Memulihkan data wilayah dari session `old()` saat form gagal validasi server-side.
  - Memangkas hingga **274 baris kode boilerplate** pada modul Master Data Sekolah.

---

### 👨‍🏫 25. Master Data Pendidik dan Tenaga Kependidikan (GTK) (Multi-Role `jenis_ptk` JSON)
- **Arsitektur Penugasan Majemuk (*Multi-Role Duties*):**
  - Mengakomodasi kebutuhan riil di sekolah di mana guru dan tenaga kependidikan sering mengemban tugas ganda/majemuk (misal: Guru Mata Pelajaran sekaligus Wali Kelas dan Pembimbing PKL, atau Kepala Lab Komputer).
  - Data penugasan disimpan secara efisien dalam format JSON array pada kolom `jenis_ptk` di tabel `gtks` (`['Guru Mapel', 'Wali Kelas', 'Pembimbing PKL']`), menghindari overhead relasi tabel pivot yang berlebihan sekaligus memfasilitasi filter query `whereJsonContains`.
- **Manajemen Akun Terpadu (`App\Support\GtkAccountManager`):**
  - Sinkronisasi otomatis entitas `Gtk` dengan akun login `User` (tipe `guru` atau `admin`).
  - Resolusi hierarkis username otomatis berbasis data identitas unik: **NIP** ➔ **NUPTK** ➔ **NIK** ➔ slug nama unik.
  - Pembuatan kredensial awal (*default password*) serta penugasan template menu akses bawaan (`MenuAccessTemplate` Guru/Staff).
  - Aksi cepat 1-klik: Reset Password (`POST /master/data-gtk/{gtk}/reset-password`) dan Sinkronisasi Status Aktif (`POST /master/data-gtk/{gtk}/toggle-status`).
  - Penonaktifan akun login secara otomatis saat data profil GTK dihapus (*soft delete*).
- **Antarmuka Interaktif dan Filter Lintas Kriteria:**
  - Tampilan ringkasan metrik (KPI Cards: Total GTK, Pendidik/Guru, Tendik, Status Aktif).
  - Toolbar filter komprehensif: Pemilih unit sekolah (`schoolFilterForm`), pencarian teks bebas (nama, NIP, NUPTK, NIK), filter Jenis PTK multi-role, Status Kepegawaian (PNS, PPPK, GTT, Honorer, dll), dan Status Aktif.
  - Tabel data adaptif dengan badge peran (`+N lagi`), tombol aksi terotorisasi, dan dialog modal detail profil asinkron (`GET /master/data-gtk/{gtk}`).
  - Dialog modal Create dan Edit terstruktur dengan grid kartu checkbox terkelompok (Tugas Pendidik vs Tugas Tenaga Kependidikan) dan form credentials.
  - Integrasi komponen unggah pasfoto `<x-image-upload>` dan standardisasi service `ImageUploader`.
- **Standardisasi Antarmuka & Kepatuhan Arsitektur UI (Audit Hari Ini):**
  - **Integrasi Cascading Wilayah 4-Tingkat Kemendagri (`InforaWilayah`):** Form modal Tambah (`create.blade.php`) dan Ubah (`edit.blade.php`) terintegrasi penuh dengan komponen `<x-searchable-select>` untuk hierarki Provinsi, Kabupaten/Kota, Kecamatan, dan Kelurahan/Desa. Terhubung dinamis dengan event `window.InforaWilayah.bindCascade`, populasi otomatis `populateCascade` saat modal Edit dibuka, dan pemulihan opsi `restoreOnError` saat validasi server gagal.
  - **Eliminasi 100% Inline Styles & Kelas Legacy Bootstrap:** Pembersihan menyeluruh seluruh atribut inline style pada tabel index, tombol aksi, dan filter form, digantikan oleh CSS token terpusat di `resources/css/app.css` dan utilitas Tailwind. Tampilan detail profil GTK (`show.blade.php`) dibersihkan dari kelas utilitas Bootstrap legacy (`d-flex`, `align-items-center`, `small`, dll.) menjadi standar Tailwind/INFORA (`flex`, `items-center`, `text-sm`, dll.).
  - **Standarisasi Komponen Form & Aksi (`<x-form-select>` & `<x-crud-button>`):** Penggantian elemen `<select>` native dengan `<x-form-select>` (yang kini mendukung alias prop `:value` di samping `:selected`) dan standarisasi tombol aksi pratinjau menggunakan `<x-crud-button action="view">` yang terotorisasi otomatis via sistem RBAC.
  - **Standarisasi Dialog Konfirmasi Universal (`<x-modal name="confirm">`):** Penggantian dialog konfirmasi bespoke manual (raw HTML dan manipulasi innerHTML manual) untuk aksi Reset Password (`modalResetPasswordGtk`) dan Toggle Status Aktif (`modalToggleStatusGtk`) dengan komponen resmi `<x-modal name="confirm">` yang diikat rapi via `InforaModals.bindConfirmButtons`.
  - **Unifikasi Resolusi Default Password (`App\Support\GtkAccountManager`):**
    - Single source of truth terpusat melalui metode `resolveDefaultPassword(Gtk $gtk, ?string $customPassword = null): string`.
    - Mengeliminasi bug regex agresif yang sebelumnya memotong spasi sah pada kata sandi kustom (*passphrase*), kini menggunakan `trim()` murni.
    - Menggunakan helper Laravel `filled()` untuk validasi ketat NIP, NUPTK, dan NIK guna memastikan string whitespace kosong diabaikan dengan benar.
    - Menyelaraskan hierarki fallback default password: **NIP** ➔ **NUPTK** ➔ **NIK** ➔ `'infora123'` secara seragam di seluruh alur pembuatan akun baru dan reset password 1-klik.
    - Transparansi kata sandi awal pada pesan flash notification saat administrator mendaftarkan GTK baru (`GtkController@store`).
  - **Pencegahan Bentrokan Rute (Route Collision):** Penempatan route eksplisit `Route::get('data-gtk/semua', ...)->name('data-gtk.index')` mendahului deklarasi resource `Route::resource('data-gtk', ...)` sehingga URL `/master/data-gtk/semua` tidak terintersepsi oleh wildcard parameter `{gtk}`.
- **Automated Test Suite:** Diuji secara menyeluruh pada [`tests/Feature/GtkTest.php`](../tests/Feature/GtkTest.php) (12 skenario pengujian feature test mencakup otentikasi, tenancy, CRUD, validasi, mutator, toggle status, dan soft delete). Total test suite aplikasi berjalan 100% sukses dengan **334 tests lulus (1.515 assertions)**.
- **💡 Rencana Penyempurnaan Formulir Input (Backlog / Ditangguhkan):**
  Untuk meningkatkan efisiensi staf tata usaha dalam penginputan GTK baru, telah disiapkan 4 alternatif pendekatan penyederhanaan formulir yang akan ditinjau kembali pada iterasi mendatang:
  1. **Mode Entri Cepat vs Mode Lengkap (*Quick vs Full Form Toggle*):** Menyediakan sakelar di bagian atas modal untuk beralih antara *Mode Cepat* (hanya menampilkan field wajib pokok: Nama, Jenis Kelamin, Status Kepegawaian, NIP/NIK, dan Jenis PTK dengan auto-kredensial akun) dan *Mode Lengkap* (menampilkan seluruh seksi detail biodata, kontak, dan foto).
  2. **Form Stepper / Wizard 3 Langkah (*Multi-Step Modal*):** Memecah formulir panjang menjadi alur bertahap dengan progress bar stepper (Langkah 1: Identitas & Kepegawaian ➔ Langkah 2: Penugasan PTK & Template Hak Akses ➔ Langkah 3: Kontak, Domisili & Pasfoto).
  3. **Seksi Kolapsibel / Accordion (*Smart Collapsible Sections*):** Mempertahankan form 1 layar di mana seksi wajib selalu terbuka di atas, sementara seksi detail tambahan (Biodata Tambahan, Kontak, Kredensial Akun, dan Pasfoto) terlipat secara default dan dapat dibuka jika diperlukan.
  4. **Fitur Impor Massal (*Batch Excel / Spreadsheet Import*):** Fasilitas unggah berkas spreadsheet (Excel/CSV) sesuai template standar Dapodik/SIM untuk mendaftarkan puluhan GTK sekaligus dalam 1 kali proses.

---

### 👤 26. Pengaturan Profil Pengguna Mandiri dan Keamanan Akun
- **Dedicated 2-Column Settings Layout (`/profile`):**
  - Mengimplementasikan halaman mandiri dengan pemisahan tata letak 2-kolom: Sidebar navigasi vertikal di kiri (`.grid-split-sidebar` dan `.tab-pills-vertical`) dan panel formulir pengaturan di kanan.
  - Kartu profil ringkas sisi kiri menampilkan avatar berukuran 72px (dengan class `.has-image` dan latar belakang transparan saat foto terpasang), nama lengkap bergelar, username, badge tipe akun (`.badge-role-*`), dan unit sekolah terdaftar.
  - **Struktur Tab Ramping Adaptif Sesuai Peran Pengguna:**
    - **Pengguna GTK (Pendidik / Tendik - 4 Tab):**
      1. *Informasi Pribadi*: Foto Avatar, Biodata & Identitas Kependudukan (Gelar, NIK, Tempat/Tanggal Lahir, Agama), Username Login, dan Keamanan Kata Sandi.
      2. *Klasifikasi & Pendidikan*: Status Kepegawaian (PNS, PPPK, Honorer, Tetap Yayasan), NIP, NUPTK, Pendidikan Terakhir, dan Jurusan/Program Studi.
      3. *Kontak & Domisili*: Nomor WhatsApp/HP, Alamat Email, Wilayah Domisili (Provinsi, Kabupaten, Kecamatan, Desa/Kelurahan via cascading dropdown `InforaWilayah`), dan Alamat Lengkap.
      4. *Status Keaktifan*: Tabel ringkasan status operasional akun sistem, status keaktifan GTK, NIP/NUPTK, dan satuan pendidikan.
    - **Pengguna Non-GTK (Super Admin, Admin Sekolah, Murid - 2 Tab):**
      1. *Informasi Pribadi*: Foto Avatar, Nama Lengkap, Alamat Email, Username Login, dan Keamanan Kata Sandi.
      2. *Status Keaktifan*: Tabel ringkasan status operasional akun sistem dan peran pengguna.
- **Konsolidasi Formulir Informasi Pribadi & Kredensial:**
  - **Kartu 1 (Identitas & Kredensial):** Mengintegrasikan pasfoto avatar circular (`<x-image-upload>`), identitas diri, dan input **Username Login** akun dalam satu formulir pembaruan utama.
  - **Kartu 2 (Keamanan & Ubah Kata Sandi):** Formulir khusus kata sandi (`current_password`, `password`, `password_confirmation`) dengan alur logout otomatis demi keamanan akun.
- **Validasi Dirty-Form & Modal Konfirmasi Pindah Tab (`modalConfirmUnsavedProfile`):**
  - Sistem secara cerdas mendeteksi perubahan input yang belum disimpan saat pengguna mengeklik tab navigasi lain.
  - Menampilkan dialog modal konfirmasi dengan opsi *Simpan & Pindah*, *Abaikan*, atau *Batal*, menjaga pengguna dari kehilangan data yang telah diketik secara tidak sengaja.
- **Single View dengan Sub-Komponen Modular (`resources/views/profile/partials/*`):**
  - Memisahkan logika tampilan ke dalam sub-komponen terisolasi (`personal.blade.php`, `employment.blade.php`, `contact.blade.php`, `status.blade.php`) untuk menjaga kode bersih, mudah dirawat, dan bebas duplikasi (*zero bloat*).
- **Deteksi Heuristik Akun Belum Lengkap (`User::needsProfileCompletion()`):**
  - Mendeteksi secara otomatis apakah akun masih menggunakan kata sandi bawaan sistem (`infora123`, `password`, `admin`, atau NIP/NUPTK/NIK pada akun GTK) atau belum melengkapi kontak (email/no_hp) dan foto profil.
  - Menampilkan banner alert peringatan onboarding di atas dashboard Super Admin dan Admin Sekolah dengan tombol langsung *"Perbarui Profil Sekarang"*.
- **Proteksi Integritas Data & Sinkronisasi Relasional GTK:**
  - Pengguna leluasa memperbarui Nama, Email, Nomor HP/WhatsApp, Alamat Domisili, dan Pasfoto Avatar (Base64 via `ImageUploader`).
  - Pembaruan kontak dan pasfoto otomatis menyinkronkan data profil [`Gtk`](../app/Models/Gtk.php) terkait secara transparan.
- **Alur Logout Otomatis Pasca Pembaruan Kata Sandi:**
  - Demi keamanan akun, sistem mengakhiri sesi aktif secara otomatis (*logout*), me-redirect pengguna ke halaman login (`route('login')`), dan menyajikan pesan sukses hijau bahwa kata sandi baru telah aktif.
- **Automated Test Suite:** Diuji menyeluruh pada [`tests/Feature/ProfileTest.php`](../tests/Feature/ProfileTest.php) (18 skenario feature tests lulus 100%, total test suite aplikasi mencapai 330 tests / 1.493 assertions).

---

### 📊 27. Layanan Universal Spreadsheet dan Fitur Impor / Ekspor Excel Data GTK
- **Layanan Terpusat Global Universal (`App\Services\SpreadsheetService`):**
  - **Arsitektur Domain-Agnostic:** Dirancang sebagai mesin pengolah lembar sebar universal untuk seluruh modul platform INFORA (GTK, Murid, Rombel, Nilai, Presensi, Pelanggaran, dll.) tanpa duplikasi logika (*DRY*).
  - **Pembuatan Template Profesional (`template()`):**
    - Menghasilkan berkas format `.xlsx` dengan styling elegan: Baris judul berkepala Royal Blue (`#1E3A8A`) dengan teks putih tebal (Bold).
    - Membekukan baris header (*freeze panes* pada baris ke-2) sehingga kolom tetap terlihat saat pengguna menggulir ke bawah.
    - Menghitung lebar kolom secara dinamis (*auto-fit column width*) dengan padding ruang baca yang proporsional.
    - Menyertakan baris data contoh yang realistis untuk memandu pengguna mengisi data dengan benar.
  - **Streaming Ekspor Hemat Memori (`export()`):**
    - Mendukung format output `.xlsx` dan `.csv`.
    - Mengalirkan (*streaming*) data secara langsung ke klien via `php://output` dengan header HTTP download resmi (`Content-Disposition: attachment; filename="..."`), mencegah akumulasi penggunaan RAM server pada dataset besar.
  - **Proteksi Preservasi Teks Numerik Panjang (*Anti Scientific Notation*):**
    - Menetapkan tipe data sel secara eksplisit sebagai teks murni (`DataType::TYPE_STRING`) via `setCellValueExplicit()` untuk data numerik berdigit panjang (NIK 16 digit, NIP 18 digit, NUPTK 16 digit, dan nomor telepon).
    - Menghilangkan sepenuhnya bug umum spreadsheet di mana Excel memotong angka penting atau mengubahnya menjadi notasi ilmiah (mis. `7.308E+15`).
  - **Universal Robust Row Reader (`readRows()`):**
    - Membaca format `.xlsx`, `.xls`, dan `.csv` secara otomatis.
    - Melakukan slugifikasi nama kolom header (mengubah teks header menjadi format `snake_case` yang bersih dan seragam).
    - Mengabaikan baris kosong secara otomatis.
    - Menerapkan sanitasi terhadap kerentanan *CSV / Spreadsheet Formula Injection* (`stripFormulaInjection`) dengan menyaring karakter awal berbahaya (`=`, `+`, `-`, `@`, `\t`, `\r`).
- **Integrasi Fitur pada Master Data GTK (`master/data-gtk`):**
  - **Onboarding Cepat GTK & Pengisian Mandiri Profil (*Quick Onboarding & Self-Service Completion*):**
    - Berkas template impor Excel dirampingkan secara presisi menjadi 6 kolom esensial pokok: `Nama Lengkap*`, `Jenis Kelamin (L/P)*`, `Status Kepegawaian*`, `Jenis PTK (pisahkan koma jika jamak)*`, `NIP`, `NIK`, `No HP / WhatsApp`, dan `Email`.
    - Modal dialog Tambah GTK (`resources/views/master/data-gtk/create.blade.php`) dirampingkan menjadi formulir cepat yang hanya memuat field esensial (identitas pokok, status kepegawaian, penugasan majemuk, kontak awal, kredensial akun, status keaktifan, dan banner pengisian mandiri).
    - Mengeliminasi beban entri manual data detail (biodata, gelar, tanggal lahir, dan alamat teks bebas) dari admin sekolah, dan mengalihkannya menjadi pengisian mandiri oleh masing-masing guru setelah login melalui menu **Pengaturan Profil** yang terintegrasi dengan validasi wilayah Kemendagri 4-tingkat.
  - **Unduh Template Resmi (`GET /master/data-gtk/template`):** Menyediakan template `Template_Import_GTK_INFORA.xlsx` lengkap dengan validasi dropdown Excel (`Jenis Kelamin` dan `Status Kepegawaian`) serta Sheet 2 `[Panduan & Referensi]` untuk kamus penugasan pendidik dan tendik.
  - **Ekspor Data GTK Terfilter (`GET /master/data-gtk/export`):** Menyaring data yang diekspor sesuai parameter filter aktif di layar (pencarian, sekolah, jenis PTK, status kepegawaian, keaktifan) tetap mempertahankan format lengkap komprehensif (18 kolom).
  - **Impor Massal GTK (`POST /master/data-gtk/import`):**
    - Validasi berkas via Form Request `ImportGtkRequest` (.xlsx, .xls, .csv, maksimal 5MB, tenancy isolation).
    - Preservasi kompatibilitas mundur (*backward compatibility*): berkas template lama (17 kolom) tetap diproses dengan aman tanpa galat.
    - Logika Upsert cerdas: Memperbarui data yang ada berdasarkan kecocokan NIK atau NIP tanpa menimbulkan duplikasi.
    - Otomasi pembuatan akun login baru via `GtkAccountManager` lengkap dengan peran hak akses dan kata sandi default hierarkis.
    - Menampilkan ringkasan hasil impor: jumlah record baru, record diperbarui, dan catatan baris yang dilewati.
- **Kepatuhan Komponen UI & Desain Sistem INFORA:**
  - Tombol **Import Excel** dan **Export Excel** pada toolbar `resources/views/master/data-gtk/index.blade.php` wajib dan telah menggunakan komponen resmi `<x-crud-button action="create">` dengan atribut `icon="upload"` dan `icon="download"`.
  - Menyediakan modal dialog impor terstandarisasi `resources/views/master/data-gtk/import.blade.php` berbasis `<x-modal name="import">` lengkap dengan kartu unduh template `.template-download-card`, komponen pengunggahan berkas drag-and-drop universal `<x-file-upload>`, dan kotak panduan berformat modern `.guideline-box` tanpa inline styles.
  - Modal tambah GTK `create.blade.php` menggunakan komponen resmi `<x-status-banner>`, `<x-form-input>`, `<x-form-select>`, `<x-form-checkbox>` tanpa tag style maupun inline styles.
- **Pencegahan Bentrokan Rute (Route Collision Fix):**
  - Rute `data-gtk/template`, `data-gtk/export`, dan `data-gtk/import` dideklarasikan tepat sebelum `Route::resource('data-gtk', ...)` pada `routes/web.php` untuk mencegah penangkapan segmen URL oleh wildcard `{gtk}` yang memicu 404 `ModelNotFoundException`.
- **Automated Test Suite:**
  - Diuji secara menyeluruh pada [`tests/Feature/GtkImportExportTest.php`](../tests/Feature/GtkImportExportTest.php) dan [`tests/Feature/GtkTest.php`](../tests/Feature/GtkTest.php) (mencakup proteksi tamu, otorisasi RBAC, download template 6-kolom + sheet referensi, ekspor berfilter, import berkas esensial, import berkas legacy 17-kolom, struktur onboarding modal create, upsert existing record, dan validasi berkas upload).
  - Rangkaian pengujian fitur GTK berkontribusi pada total test suite aplikasi yang solid.

---

### 📚 28. Master Data Tingkatan Kelas (Tingkat X, XI, XII dan Fase Kurikulum Merdeka)
- **Rasionalisasi & Peran Arsitektural:**
  - Penjenjangan tingkatan kelas merupakan fondasi utama pengelompokan Rombongan Belajar (Rombel), pemetaan kurikulum (K13 vs Kurikulum Merdeka), dan jadwal KBM di satuan pendidikan (SMA, SMK, maupun MA).
  - Setiap sekolah memiliki struktur tingkatan spesifik (contoh: SMA/SMK dengan Tingkat X, XI, XII / 10-12, atau program SMK 4 tahun hingga tingkat 13), sehingga data penjenjangan dikelola per unit sekolah (`school_id`) dengan isolasi tenancy ketat.
- **Fitur Pokok & Antarmuka Pengguna (`master/data-tingkatan`):**
  - **Identitas Tingkatan & Urutan Alami:** Menyimpan notasi kode tingkatan (`kode`), nama lengkap (`nama`), dan angka urutan kelas alami (`tingkat_angka`, 1-13) yang diurutkan otomatis via query scope `scopeOrdered`.
  - **Dukungan Fase Kurikulum Merdeka:** Menyediakan atribut opsional `fase` yang terhubung ke datalist referensi resmi Kemendikbudristek (Fase E untuk kelas 10, Fase F untuk kelas 11-12).
  - **Kartu Metrik KPI:** 4 kartu ringkasan berbasis `<x-stats-grid>` dan `<x-stat-card>`: Total Tingkatan, Tingkatan Aktif, Non-Aktif, dan Fase Kurikulum.
  - **Aksi Cepat & Modal Modular:** Toggle status aktif 1-klik via HTTP POST, serta dialog modal Tambah (`create.blade.php`) dan Ubah (`edit.blade.php`) terintegrasi `InforaModals` dan Form Requests.
  - **Formatting Otomatis:** Kode diformat UPPERCASE otomatis dan nama/fase diformat Title Case melalui Eloquent Mutator dan helper `TextFormatter`.
- **Automated Test Suite:**
  - Diuji secara menyeluruh melalui [`tests/Feature/TingkatanTest.php`](../tests/Feature/TingkatanTest.php) (16 feature tests mencakup otentikasi, otorisasi RBAC, isolasi sekolah, validasi keunikan berjenjang, toggle status, dan operasi CRUD).
  - Total test suite aplikasi meningkat menjadi **371 tests lulus 100% (1.728 assertions)**.

---

### 🏫 29. Master Data Rombongan Belajar (Rombel / Kelas)
- **Rasionalisasi & Peran Arsitektural:**
  - Rombongan belajar (rombel) merupakan entitas sentral yang menghubungkan tahun ajaran aktif, penjenjangan tingkatan kelas, peminatan/jurusan kejuruan, penugasan wali kelas (GTK), dan alokasi kapasitas murid di ruangan kelas.
  - Setiap rombel diisolasi secara ketat per unit sekolah (`school_id`) dan terikat dengan tahun ajaran (`tahun_ajaran_id`).
- **Fitur Pokok & Antarmuka Pengguna (`rombel/kelas`):**
  - **Asisten Penamaan & Kode Otomatis:** Antarmuka modal `create.blade.php` dan `edit.blade.php` dilengkapi asisten saran nama rombel otomatis berbasis kombinasi tingkatan, jurusan, dan nomor urut paralel (mis. *X TKJ 1*, *XI IPA 2*).
  - **Penugasan Wali Kelas & Kapasitas Ruangan:** Relasi langsung ke data GTK aktif sebagai wali kelas, penentuan nama ruangan/lokasi kelas, serta pembatasan kapasitas maksimal murid.
  - **Kartu Metrik KPI:** 4 kartu metrik berbasis `<x-stats-grid>` dan `<x-stat-card>`: Total Rombel, Rombel Aktif, Rombel Non-Aktif, dan Total Kapasitas Murid.
  - **Aksi Cepat & Modal Modular:** Toggle status aktif 1-klik, rute resource `/rombel/kelas`, dan dialog konfirmasi hapus terpadu via `InforaModals`.
  - **Mapping Rombel:** Menu **Administrasi → Rombel & Bimbingan → Mapping Rombel** memakai halaman `rombel.mapping-rombel.index`. Pilih kelas aktif, lalu centang murid yang akan masuk; anggota lama sudah tercentang. Pencarian nama/NIS/NISN mempertahankan pilihan, dan Pilih Semua berlaku pada hasil yang tampil. Simpan Mapping memerlukan izin Ubah; pilihan yang dilepas menjadi tanpa kelas, murid dari kelas lain berpindah, dan murid nonaktif tetap dipertahankan. Penyimpanan menggunakan relasi `murids.kelas_id` dalam transaksi serta validasi sekolah. Seeder hanya menyelesaikan progres submenu yang sudah tersedia. Diuji melalui [`MappingRombelTest.php`](../tests/Feature/MappingRombelTest.php) dan [`MappingRombel.test.js`](../tests/Unit/MappingRombel.test.js).
- **Automated Test Suite:**
  - Diuji secara menyeluruh melalui [`tests/Feature/KelasTest.php`](../tests/Feature/KelasTest.php) (15 skenario feature test mencakup otentikasi, otorisasi RBAC, isolasi tenancy, validasi keunikan nama rombel per tahun ajaran, dan operasi CRUD).

---

### 👨‍🎓 30. Master Data Murid (Peserta Didik), Standardisasi Validasi NISM/NISN & UI Validasi Terpadu
- **Rasionalisasi & Peran Arsitektural:**
  - Modul Master Data Murid mengelola data pokok peserta didik di seluruh tingkatan satuan pendidikan (SMA, SMK, dan Madrasah Aliyah - MA) yang terisolasi pada sekolah aktif.
  - Mengintegrasikan siklus hidup akun login murid secara otomatis tanpa perlu pembuatan manual berulang kali, terhubung dengan profil biodata dan rombongan belajar.
- **Validasi Cerdas Kemenag & Kemendikbud Tanpa Kolom Redundan:**
  - **Aturan NISM Kemenag:** Pada satuan pendidikan madrasah (MI, MTs, MA), Nomor Induk Siswa Madrasah (NISM) merupakan pengenal wajib berkode 18 digit numerik. Sistem secara cerdas mengadaptasi aturan validasi pada kolom `nis` di Form Requests (`StoreMuridRequest`, `UpdateMuridRequest`) sehingga sekolah madrasah wajib mengisi 18 digit tanpa perlu menambah kolom baru di basis data.
  - **Aturan NISN Kemendikbudristek:** Validasi format standar Pusdatin Kemendikbudristek di mana NISN bersifat numerik dengan batas maksimal 10 digit angka.
- **Penyempurnaan Antarmuka Validasi Galat (Form Error UI Interaktif):**
  - **Eliminasi Default Browser Tooltip Bubble:** Formulir entri modal dilengkapi atribut `novalidate` untuk menonaktifkan tooltip pop-up bawaan browser yang sering kali tidak konsisten antar-peramban dan mengganggu estetika antarmuka.
  - **Modul Client-Side `infora-validation.js`:** Menghadirkan pendeteksi validasi otomatis dengan efek visual getar (*vibration shake animation*), border merah semantik (`var(--danger)`), serta hint teks galat langsung di bawah input terkait melalui komponen resmi `<x-form-error>`.
- **Standardisasi Komponen Universal `<x-avatar>` & Sinkronisasi Dua Arah:**
  - **Komponen Ringkas `<x-avatar>`:** Komponen Blade universal yang bersih dengan 3 props esensial (`src`, `name`, `size`), otomatis menghasilkan 2 inisial huruf kapital berlatar gradien brand INFORA (`.user-avatar-circle`) bila foto tidak tersedia.
  - **Aksesor Bidirectional Foto Profil:** Menghadirkan aksesor `foto_url` dan `avatar_url` pada model `Murid`, `Gtk`, dan `User` sehingga foto yang diunggah oleh murid melalui menu **Pengaturan Profil** tersinkronisasi otomatis dan tampil secara sempurna pada tabel master maupun kartu profil Data Murid.
- **Konsistensi Nomenklatur Murid:**
  - Melakukan pembersihan total (*strict refactoring*) dari istilah legacy `siswa` menjadi murni `murid` di seluruh arsitektur (controller, model, view, Form Request, test suite, dan helper `User::isMurid()`).
- **Automated Test Suite:**
  - Diuji secara menyeluruh melalui [`tests/Feature/MuridTest.php`](../tests/Feature/MuridTest.php) dan [`tests/Feature/MuridImportExportTest.php`](../tests/Feature/MuridImportExportTest.php) (22 skenario feature test lulus 100%).

---

### 📸 31. Pendaftaran Wajah & Absensi Murid Berbasis Face Recognition
- **Pendaftaran Wajah (`pendaftaran_muka.index`):** `PendaftaranMukaController` dan model `MuridFaceProfile` mengelola sampel foto & vektor *face descriptor* murid secara aktif dengan kartu KPI kesiapan per rombel.
- **Kiosk Absensi & Rekap Harian (`absen_murid.index`):** `AbsenMuridController` dan model `AbsensiMurid` memproses absensi masuk/pulang beserta skor kemiripan (`match_score`), optimasi query tanggal, caching descriptor wajah, dan perintah CLI pemangkasan foto lama `./dev artisan infora:prune-attendance-photos` (`PruneAttendancePhotosCommand`).
- **Automated Test Suite:** Diuji melalui [`tests/Feature/PendaftaranMukaTest.php`](../tests/Feature/PendaftaranMukaTest.php) dan [`tests/Feature/AbsenMuridTest.php`](../tests/Feature/AbsenMuridTest.php).

---

### 🏫 32. Mode Sekolah Tunggal (`1 Sekolah = 1 Database`), MariaDB Tuning & CLI Operasional
- **Isolasi 1 Sekolah = 1 Database:** `Controller::resolveSchoolContext()`, `School::current()`, trait `ResolvesSingleSchoolInput`, dan pembatasan 1 profil sekolah aktif per database pada `SchoolController::store()` memastikan data operasional tiap sekolah terisolasi penuh.
- **Kesiapan MariaDB & Shared Hosting:** Default `.env.example` diarahkan ke `DB_CONNECTION=mariadb`, `SESSION_DRIVER=file`, dan `CACHE_STORE=file` dengan collation seragam `utf8mb4_unicode_ci`. `DatabaseBackupService` turut mendukung ekspor SQL ringan tanpa tabel wilayah.
- **CLI Setup Instan:** Command `./dev artisan infora:setup-school` (`SetupSchoolCommand`) dan `./dev artisan infora:init-school` (`InitSchoolCommand`) mengotomasi migrasi, seeding dasar, symlink storage, profil sekolah, dan akun admin awal.
- **Pemulihan Admin Setelah Penghapusan Lama:** `infora:init-school` memakai kembali akun admin ber-username NPSN yang belum terhubung ke sekolah, dengan mempertahankan kata sandi dan izin sebelumnya. Jika profil sudah tersimpan sebelum sinkronisasi gagal, jalankan `./dev artisan infora:init-school --force`. Akun dengan peran lain atau milik sekolah lain ditolak; kegagalan pembuatan admin membatalkan pembuatan profil baru. Diuji melalui [InitSchoolCommandTest.php](../tests/Feature/InitSchoolCommandTest.php).
- **Automated Test Suite:** Diuji pada [`tests/Feature/SingleSchoolModeTest.php`](../tests/Feature/SingleSchoolModeTest.php).

---

### 🚧 33. Pelacakan Progres Pengembangan Realtime & Standardisasi Rute `.index`
- **Progres Fitur Terukur (`menus` & `sub_menus`):** Penambahan kolom `dev_progress`, `dev_stage`, `dev_note`, dan `dev_version`, trait `TracksDevelopmentProgress` & `ValidatesDevelopmentProgress`, serta partial `dev-progress-fields.blade.php`.
- **Polling Status Realtime:** `UnderDevelopmentController::status()` (`GET /system/under-development/status`) menyediakan pembaruan progres fitur secara langsung pada tampilan `resources/views/system/under-development.blade.php`, diuji di [`tests/Feature/System/UnderDevelopmentTest.php`](../tests/Feature/System/UnderDevelopmentTest.php).
- **Konvensi Rute `.index`:** Eliminasi 10 rute duplikat `*/semua` dan penyeragaman rute index non-resource di `routes/web.php` menjadi konvensi standar `.index` (`system.referensi.index`, `sistem.user.index`, `konfigurasi-sekolah.tahun-ajaran.index`, `backup-restore.index`, `pendaftaran_muka.index`, `absen_murid.index`).

---

### 34. Absensi QR Harian dan Per Jam Pelajaran
- **Pendaftaran:** Pada `konfigurasi-sekolah.regis-qr.index`, pilih murid aktif yang sudah ada, lalu unduh kartu QR PNG. Tombol Daftarkan Murid menampilkan modal arahan dan tombol Buka Data Murid ketika belum ada murid aktif. Jika seluruh murid sudah memiliki QR, tombol tetap aktif dan langsung menuju Data Murid untuk menambahkan murid baru. Pembuatan ulang menonaktifkan QR lama; pencabutan kode menjaga data murid dan riwayat absensi.
- **Pemindaian:** `absensi-kbm.qrscan.index` menerima kamera dan scanner USB. Tombol Mulai Kamera memeriksa dukungan API kamera dan konteks aman dari browser sebelum meminta izin. Elemen video ditampilkan sebelum inisialisasi dan pemanggilan `QrScanner.start()` agar pratinjau tetap terlihat ketika kamera aktif atau dimulai kembali. HTTPS, localhost, serta alamat HTTP yang diperlakukan aman oleh browser dapat menggunakan kamera. Pilih mode harian masuk/pulang, atau buat sesi pelajaran dari kelas, mata pelajaran, tanggal, dan rentang jam yang ditentukan.
- **Petunjuk:** Syarat yang belum terpenuhi dan kegagalan pemindaian/pencatatan ditampilkan dalam modal dengan daftar langkah perbaikan. Formulir sesi dibuka kembali dengan nilai lama dan daftar error ketika validasi gagal.
- **Indikator Pembacaan:** Bingkai pemindaian menunjukkan area kamera yang diperiksa, dan garis muncul pada QR yang terdeteksi. Indikator di kamera menampilkan Mencari QR, QR terbaca/Mencatat absensi, Absensi tercatat/Sudah tercatat setelah konfirmasi server, atau petunjuk kegagalan berwarna merah. Tombol Catat Absensi dinonaktifkan selama pencatatan berlangsung.
- **Kehadiran Pelajaran:** QR hanya diterima untuk anggota kelas pada rentang waktu sesi. Satu murid hanya dicatat sekali per sesi; sesi berikutnya menerima QR yang sama. Kehadiran harian memakai tabel yang sama dengan absensi wajah.
- **Hubungan ke Jadwal:** Halaman `pembelajaran.jadwal-ajar.index` dan scanner memakai sumber sesi/presensi yang sama. Guru membuka pertemuan hari ini tanpa mengisi ulang kelas/mapel/tanggal/jam; peserta, guru pelaksana, dan waktu disimpan untuk riwayat.
- **Suara:** Nama murid disebutkan setelah server berhasil menyimpan kehadiran. Pengumuman diantrekan untuk setiap murid; scan berulang tidak mengulang suara. Tombol Tes Suara tersedia untuk memeriksa dukungan perangkat.
- **Pengujian:** [QrRegistrationTest](../tests/Feature/QrRegistrationTest.php), [QrAttendanceTest](../tests/Feature/QrAttendanceTest.php), dan [VoiceGreeter](../tests/Unit/VoiceGreeter.test.js).

---

### 35. Penugasan Mengajar
- **Lokasi:** **ADMINISTRASI → Rombel & Bimbingan → Penugasan Mengajar**, memakai rute menu `rombel.penugasan-mengajar` dan halaman `rombel.penugasan-mengajar.index`.
- **Data:** Guru pengampu, kelas, mapel, tahun ajaran, semester, jumlah JP per minggu, tanggal mulai/selesai, status, dan keterangan. Seluruh referensi menggunakan master yang sudah ada.
- **JP per Minggu:** Memilih mapel otomatis mengisi nilai awal dari beban jam mata pelajaran dan tetap memungkinkan penyesuaian. Modal edit memakai JP tersimpan; input pengguna dipertahankan setelah validasi gagal. Perubahan beban jam master tidak mengubah penugasan lama secara otomatis.
- **Pengelolaan:** Modal tambah, ubah, dan konfirmasi hapus; pencarian guru/mapel/kelas; filter periode, guru, kelas, dan status; ringkasan mengikuti filter.
- **Import Excel:** Pilih tahun ajaran dan semester pada modal `rombel.penugasan-mengajar.import`. Template `rombel.penugasan-mengajar.template` memuat Identitas Guru (NIK), Kode Kelas, Kode Mapel, JP per Minggu, Tanggal Mulai, dan Tanggal Selesai; tiga kolom pertama wajib. Excel/XLS/CSV maksimal 5 MB diterima. JP kosong memakai beban mapel untuk data baru atau JP lama untuk pembaruan; tanggal kosong mengikuti rentang semester. Guru, kelas, mapel, semester, dan kedua tanggal yang sama memperbarui data dengan izin Ubah. ID, status, dan keterangan lama dipertahankan. Hasil menampilkan jumlah baru/diperbarui/dilewati dan maksimal 10 rincian kesalahan; modal memakai pemulihan validasi terpusat.
- **Integritas:** Sekolah dan tahun ajaran harus konsisten, masa berlaku berada dalam semester, dan penugasan aktif yang sama tidak boleh bertumpang tindih. Perubahan/hapus dari formulir lama ditolak melalui pemeriksaan versi; master dan periode terkait tetap terlindungi.
- **Dropdown template:** Identitas Guru, Kode Kelas, dan Kode Mapel menyediakan daftar pilihan data aktif sekolah sampai baris 500 melalui konfigurasi `options` yang sama dengan template GTK/Murid/Mapel. Identitas guru menggunakan NIK saja; layanan spreadsheet otomatis menyediakan named range dengan sel sumber terisi untuk daftar yang panjang.
- **Pengujian:** [PenugasanMengajarTest](../tests/Feature/PenugasanMengajarTest.php) mencakup alur berhasil, validasi, izin CRUD, isolasi sekolah, duplikasi, versi, dan integrasi navigasi.
- **Pengujian impor:** [PenugasanMengajarImportTest](../tests/Feature/PenugasanMengajarImportTest.php) mencakup isi pilihan dropdown pada XLSX dan pemilihannya untuk impor, sumber daftar yang panjang, referensi, periode, JP, tanggal, pembaruan, hak akses, duplikasi, berkas tidak valid, serta pemulihan modal.

---

### 36. Import Excel Data Mata Pelajaran
- **Lokasi:** **ADMINISTRASI → Master → Data Mata Pelajaran → Import Excel**. Tombol membuka modal unggah dan menyediakan template melalui `master.data-mapel.template`; pengunggahan menggunakan `master.data-mapel.import`.
- **Format:** Excel/CSV maksimal 5 MB. Kolom wajib adalah Kode, Nama Mata Pelajaran, Kelompok, dan Beban Jam (JP); Kode Jurusan bersifat opsional. Template memuat panduan dan referensi jurusan sekolah aktif. Data baru otomatis aktif.
- **Pembaruan:** Kode mapel yang sama memperbarui data yang ada dengan izin ubah. Kode Jurusan kosong mempertahankan jurusan lama; status aktif dikelola melalui perubahan data. Singkatan dan Keterangan tidak diimpor. Kode mapel ambigu atau kode jurusan asing/tidak unik dilaporkan sebagai data yang dilewati.
- **Hasil:** Ringkasan jumlah baru, diperbarui, dan dilewati, dengan maksimal 10 rincian kesalahan. Berkas kosong, rusak, atau header tidak sesuai memunculkan validasi pada modal.
- **Pengujian:** [MapelImportTest](../tests/Feature/MapelImportTest.php) dan [MapelTest](../tests/Feature/MapelTest.php): 51 tes terkait lulus.

---

### 37. Import Excel Data Kelas

- **Lokasi:** **ADMINISTRASI → Rombel & Bimbingan → Data Kelas → Import Excel**. Modal memakai `rombel.kelas.import`; template tersedia melalui `rombel.kelas.template`.
- **Format:** Excel/CSV maksimal 5 MB. Kode Kelas, Nama Kelas, dan Kode Tingkatan wajib; Kode Jurusan, Ruangan, Kapasitas, dan NIP Wali Kelas opsional. Tahun ajaran tujuan dipilih pada modal. Template menyediakan referensi aktif dari sekolah yang sama serta mempertahankan kode/NIP sebagai teks.
- **Pembaruan:** Kode kelas dicocokkan dalam sekolah dan tahun ajaran tujuan. Data lama diperbarui dengan izin ubah sambil mempertahankan ID, status, keterangan, serta kolom opsional yang kosong. Nama kelas harus tetap unik dalam sekolah dan tahun ajaran tersebut. Kode atau referensi yang ambigu dilaporkan sebagai data yang dilewati.
- **Data baru:** Otomatis aktif, dengan kapasitas 36 bila kosong. Status Aktif dan Keterangan dikelola melalui perubahan data.
- **Hasil:** Ringkasan data baru, diperbarui, dan dilewati, dengan maksimal 10 rincian kesalahan. Validasi unggahan membuka kembali modal impor.
- **Pengujian:** [KelasImportTest](../tests/Feature/KelasImportTest.php) mencakup izin, template, pembaruan, referensi sekolah, status, dan unggahan yang tidak valid.

---

## 🎯 Jadwal Pelajaran dan Pengembangan Berikutnya — 13 Desember 2026

**Jadwal Pelajaran tersedia:** **AKADEMIK → Pembelajaran → Jadwal Pelajaran**, dengan rute menu `pembelajaran.jadwal-ajar` dan halaman `pembelajaran.jadwal-ajar.index`. Jadwal manual memakai penugasan dan periode yang tersedia, dapat difilter per kelas/guru/ruang, serta memeriksa bentrok dan kelebihan alokasi JP. Penugasan/Mapping Rombel tetap pada Administrasi → Rombel & Bimbingan; Kalender tetap pada Konfigurasi Sekolah.

| Paket rilis pertama | Hasil yang tersedia |
| --- | --- |
| JAD-01 | Waktu/JP manual, ruang reguler otomatis dari kelas pada penugasan saat jadwal ditambah/diubah, peserta pada saat pembukaan hari ini, tabel jadwal, dan penggunaan kembali sesi lama sudah ditetapkan |
| JAD-02 | Jadwal mingguan manual berdasarkan penugasan dapat dikelola/dilihat per kelas/guru/ruang, dengan izin, masa berlaku, dan validasi bentrok |
| JAD-03 | Jadwal dan scanner QR memakai sesi yang sama; kalender/`libur_kbm` diterapkan; pembukaan berulang/bersamaan tidak menggandakan sesi atau kehadiran |
| JAD-04 | Peserta/waktu/pelaksana lama serta sesi/presensi yang tersedia terjaga; pembatalan dan penggantian terhubung ke asalnya |

**Kriteria rilis:** operator menyusun jadwal → guru berwenang membuka pertemuan → QR menyimpan kehadiran pada sesi yang sama. Sesi memakai perluasan `sesi_absensi_murids`, presensi memakai `absensi_pelajaran_murids`, dan Jurnal KBM mendatang merujuk pertemuan tersebut.

**Ruang:** formulir jadwal reguler menampilkan ruang kelas otomatis tanpa entri manual; ruangan yang kosong dilengkapi melalui Data Kelas sebelum jadwal disimpan. Pertemuan pengganti dapat memakai ruang lain. Ruang pertemuan yang sudah dibuka tetap tersimpan dalam riwayat.

**Urutan lanjutan:** Perangkat/Bahan Ajar dan Jurnal KBM pada Pembelajaran → manual/status/koreksi/rekap melalui sumber presensi yang tersedia → asesmen/pendampingan/rapor → supervisi dan bukti mutu dari kegiatan asal. Riwayat peserta perlu dilengkapi karena Mapping Rombel saat ini menyimpan kelas terkini melalui `murids.kelas_id`.

Generator otomatis, drag-and-drop, impor/ekspor khusus jadwal, PDF, dan portal tambahan ditinjau setelah rilis pertama. Rincian serta keputusan yang masih terbuka ada pada [panduan akademik Bagian 7.4](../docs/PANDUAN_PENGEMBANGAN_MODUL_AKADEMIK.md#74-ak-04--kalender-dan-jadwal) dan [paket pekerjaan Bagian 17.4](../docs/PANDUAN_PENGEMBANGAN_MODUL_AKADEMIK.md#174-target-rilis-jadwal-pelajaran-dan-urutan-lanjutan); status implementasi mengikuti [TODO](TODO.md).

---

## 🔗 Navigasi Dokumen Terkait
- 🏠 **[README Utama](../README.md):** Gambaran umum, prasyarat, dan panduan menjalankan proyek.
- 🎨 **[DESIGN.md](DESIGN.md):** Spesifikasi arsitektur teknis, sistem peran (RBAC), skema database, dan UI/UX.
- 📋 **[TODO.md](TODO.md):** Roadmap tahapan pengembangan (Fase 1 sampai Fase 6).
- 📘 **[PANDUAN_MODUL_DAN_AKREDITASI.md](PANDUAN_MODUL_DAN_AKREDITASI.md):** Panduan resmi penambahan modul SIM Sekolah dan target akreditasi lintas jenjang (SD, SMP, SMA, SMK/MA).
- 📘 **[Panduan Pengembangan Modul Akademik](../docs/PANDUAN_PENGEMBANGAN_MODUL_AKADEMIK.md):** Penempatan menu, hubungan jadwal/sesi/presensi, target rilis, dan kriteria penerimaan.
- 🖼️ **[BRANDING.md](docs/BRANDING.md):** Filosofi penamaan brand, aset logo lockup, dan app icon.
- 🛠️ **[TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md):** Solusi kendala teknis dan instalasi container.
