<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Katalog Ikon Resmi INFORA (100% Free dan Open Source - Lucide Icons)
    |--------------------------------------------------------------------------
    |
    | Seluruh ikon di bawah ini berasal dari keluarga Lucide Icons berlisensi
    | open-source (ISC License), bebas digunakan tanpa lisensi berbayar.
    | Ikon dirender secara native berbasis SVG oleh komponen Blade <x-icon>.
    |
    */

    'categories' => [
        'all' => 'Semua Ikon',
        'navigasi' => 'Navigasi dan Tampilan',
        'wilayah' => 'Wilayah dan Lokasi',
        'akademik' => 'Sekolah dan Akademik',
        'data' => 'Data dan Arsip',
        'pengguna' => 'Pengguna dan SDM',
        'sistem' => 'Sistem dan Keamanan',
        'umum' => 'Komunikasi dan Umum',
    ],

    'icons' => [
        [
            'name' => 'qr-code',
            'label' => 'Kode QR / Absensi',
            'category' => 'data',
            'keywords' => 'qr kode scan pemindai absensi kehadiran kartu murid',
        ],
        // Navigasi dan Tampilan
        [
            'name' => 'compass',
            'label' => 'Kompas / Penjelajah',
            'category' => 'navigasi',
            'keywords' => 'kompas penjelajah arah navigasi modul peta wilayah daerah',
        ],
        [
            'name' => 'layers',
            'label' => 'Layer / Modul Sistem',
            'category' => 'navigasi',
            'keywords' => 'layer modul tumpukan paket sistem kategori',
        ],
        [
            'name' => 'menu',
            'label' => 'Menu Bar Navigasi',
            'category' => 'navigasi',
            'keywords' => 'menu bar navigasi daftar opsi hamburger',
        ],
        [
            'name' => 'list-tree',
            'label' => 'Hierarki / Sub-Menu',
            'category' => 'navigasi',
            'keywords' => 'pohon hierarki sub-menu cabang relasi tree',
        ],
        [
            'name' => 'dashboard',
            'label' => 'Dashboard Utama',
            'category' => 'navigasi',
            'keywords' => 'dashboard beranda ringkasan statistik panel utama',
        ],
        [
            'name' => 'grid',
            'label' => 'Grid Aplikasi',
            'category' => 'navigasi',
            'keywords' => 'grid kotak menu kumpulan aplikasi modul',
        ],
        [
            'name' => 'external-link',
            'label' => 'Tautan Luar / Eksternal',
            'category' => 'navigasi',
            'keywords' => 'tautan luar link eksternal portal buka tab baru website redirect url',
        ],

        // Wilayah dan Lokasi
        [
            'name' => 'map-pin',
            'label' => 'Pin Lokasi / Wilayah',
            'category' => 'wilayah',
            'keywords' => 'wilayah lokasi peta map pin daerah tempat titik koordinat alamat domisili zonasi provinsi kota kabupaten kecamatan kelurahan',
        ],
        [
            'name' => 'map',
            'label' => 'Peta Wilayah / Geografis',
            'category' => 'wilayah',
            'keywords' => 'peta map wilayah daerah geografis zonasi area batas pulau provinsi kabupaten kota kecamatan desa batas-wilayah',
        ],
        [
            'name' => 'navigation',
            'label' => 'Navigasi / Arah Wilayah',
            'category' => 'wilayah',
            'keywords' => 'navigasi arah panah rute rute-wilayah kompas wilayah lokasi gps koordinat tujuan penunjuk',
        ],
        [
            'name' => 'locate',
            'label' => 'Titik Koordinat / GPS',
            'category' => 'wilayah',
            'keywords' => 'lokasi gps koordinat posisi titik temu radar pantau wilayah deteksi presisi titik-lokasi',
        ],
        [
            'name' => 'flag',
            'label' => 'Batas Wilayah / Zona',
            'category' => 'wilayah',
            'keywords' => 'bendera batas patok teritorial wilayah distrik zona penanda area kewilayahan',
        ],
        [
            'name' => 'milestone',
            'label' => 'Patok / Batas Daerah',
            'category' => 'wilayah',
            'keywords' => 'rambu patok penunjuk arah plang jalan batas wilayah kilometer jarak tonggak daerah',
        ],
        [
            'name' => 'signpost',
            'label' => 'Papan Arah / Rute Daerah',
            'category' => 'wilayah',
            'keywords' => 'papan arah rute simpang persimpangan daerah wilayah penunjuk jalan plang marka',
        ],

        // Sekolah dan Akademik
        [
            'name' => 'school',
            'label' => 'Gedung Sekolah',
            'category' => 'akademik',
            'keywords' => 'sekolah gedung madrasah kampus instansi pendidikan',
        ],
        [
            'name' => 'graduation-cap',
            'label' => 'Topi Toga / Kelulusan',
            'category' => 'akademik',
            'keywords' => 'toga kelulusan alumni wisuda akademik jenjang',
        ],
        [
            'name' => 'book-open',
            'label' => 'Buku Terbuka / Kurikulum',
            'category' => 'akademik',
            'keywords' => 'buku terbuka kurikulum pembelajaran pelajaran belajar mengajar materi bahan ajar jurnal kbm baca silabus',
        ],
        [
            'name' => 'book-closed',
            'label' => 'Buku / Modul Belajar',
            'category' => 'akademik',
            'keywords' => 'buku modul perpustakaan literatur referensi',
        ],
        [
            'name' => 'award',
            'label' => 'Prestasi dan Nilai',
            'category' => 'akademik',
            'keywords' => 'prestasi penghargaan medali piagam sertifikat nilai raport ranking',
        ],
        [
            'name' => 'calculator',
            'label' => 'Kalkulator / Hitung Nilai',
            'category' => 'akademik',
            'keywords' => 'kalkulator hitung nilai matematika statistik bobot',
        ],

        // Data dan Arsip
        [
            'name' => 'database',
            'label' => 'Basis Data / Master Data',
            'category' => 'data',
            'keywords' => 'database basis data master penyimpanan data server sql tabel',
        ],
        [
            'name' => 'table',
            'label' => 'Tabel Data / Rekapitulasi',
            'category' => 'data',
            'keywords' => 'tabel data baris kolom matriks rekap spreadsheet excel',
        ],
        [
            'name' => 'folder',
            'label' => 'Folder Berkas',
            'category' => 'data',
            'keywords' => 'folder direktori berkas arsip dokumen kelompok',
        ],
        [
            'name' => 'file-text',
            'label' => 'Dokumen / Laporan',
            'category' => 'data',
            'keywords' => 'dokumen laporan lembaran surat teks formulir cetak pdf',
        ],
        [
            'name' => 'clipboard-list',
            'label' => 'Catatan / Checklist',
            'category' => 'data',
            'keywords' => 'catatan checklist tugas inventaris agenda presensi daftar',
        ],
        [
            'name' => 'calendar',
            'label' => 'Kalender / Jadwal',
            'category' => 'data',
            'keywords' => 'kalender jadwal waktu agenda tanggal kegiatan semester',
        ],
        [
            'name' => 'building',
            'label' => 'Fasilitas dan Sarpras',
            'category' => 'data',
            'keywords' => 'sarana prasarana gedung ruangan fasilitas kelas laboratorium',
        ],
        [
            'name' => 'tag',
            'label' => 'Tag / Label Kategori',
            'category' => 'data',
            'keywords' => 'tag label kategori penanda jenis kelompok klasifikasi',
        ],
        [
            'name' => 'archive',
            'label' => 'Arsip Berkas / Riwayat',
            'category' => 'data',
            'keywords' => 'arsip berkas kotak riwayat dokumen lampau simpan data',
        ],
        [
            'name' => 'printer',
            'label' => 'Cetak Dokumen / Laporan',
            'category' => 'data',
            'keywords' => 'cetak print printer cetakan dokumen laporan kertas cetak-data',
        ],

        // Pengguna dan SDM
        [
            'name' => 'users',
            'label' => 'Grup Murid / Pengguna',
            'category' => 'pengguna',
            'keywords' => 'pengguna murid rombel santri murid kelompok orang tim',
        ],
        [
            'name' => 'user',
            'label' => 'Pengguna Tunggal / Profil',
            'category' => 'pengguna',
            'keywords' => 'pengguna user akun profil biodata individu',
        ],
        [
            'name' => 'user-check',
            'label' => 'Verifikasi / Presensi',
            'category' => 'pengguna',
            'keywords' => 'presensi hadir absensi verifikasi konfirmasi ceklis izin',
        ],
        [
            'name' => 'user-plus',
            'label' => 'Registrasi / Murid Baru',
            'category' => 'pengguna',
            'keywords' => 'ppdb registrasi daftar tambah murid baru pendaftaran calon',
        ],
        [
            'name' => 'briefcase',
            'label' => 'Pegawai / Guru / Tenaga Pendidik',
            'category' => 'pengguna',
            'keywords' => 'guru tenaga pendidik staf karyawan tata usaha pegawai sdm',
        ],

        // Sistem dan Keamanan
        [
            'name' => 'shield-check',
            'label' => 'Keamanan dan Hak Akses',
            'category' => 'sistem',
            'keywords' => 'keamanan hak akses permission proteksi role peran firewall aman',
        ],
        [
            'name' => 'shield',
            'label' => 'Perlindungan Sistem',
            'category' => 'sistem',
            'keywords' => 'tameng pelindung proteksi keamanan enkripsi',
        ],
        [
            'name' => 'settings',
            'label' => 'Pengaturan Konfigurasi',
            'category' => 'sistem',
            'keywords' => 'pengaturan konfigurasi setting opsi gear preferensi kontrol',
        ],
        [
            'name' => 'sliders',
            'label' => 'Parameter Sistem',
            'category' => 'sistem',
            'keywords' => 'parameter tuning pengaturan filter opsi opsi-lanjutan',
        ],
        [
            'name' => 'key',
            'label' => 'Kunci / Token Otorisasi',
            'category' => 'sistem',
            'keywords' => 'kunci token api akses otentikasi lisensi sandi',
        ],
        [
            'name' => 'lock',
            'label' => 'Kunci Gembok',
            'category' => 'sistem',
            'keywords' => 'gembok privasi rahasia kunci proteksi keamanan',
        ],
        [
            'name' => 'activity',
            'label' => 'Log Aktivitas / Audit',
            'category' => 'sistem',
            'keywords' => 'log aktivitas detak audit riwayat pemantauan monitor',
        ],
        [
            'name' => 'bar-chart',
            'label' => 'Statistik dan Grafik',
            'category' => 'sistem',
            'keywords' => 'statistik grafik performa visualisasi data metrik diagram',
        ],

        // Komunikasi dan Umum
        [
            'name' => 'bell',
            'label' => 'Notifikasi dan Pengumuman',
            'category' => 'umum',
            'keywords' => 'lonceng notifikasi pengumuman pemberitahuan info peringatan',
        ],
        [
            'name' => 'mail',
            'label' => 'Surel / Kotak Pesan',
            'category' => 'umum',
            'keywords' => 'surat surel email pesan inbox kirim korespondensi',
        ],
        [
            'name' => 'credit-card',
            'label' => 'Keuangan / Pembayaran SPP',
            'category' => 'umum',
            'keywords' => 'keuangan spp bayar cicilan kas tagihan transaksi biaya invoice',
        ],
        [
            'name' => 'globe',
            'label' => 'Portal Publik / Web',
            'category' => 'umum',
            'keywords' => 'portal website situs publik internet online domain wilayah global regional bumi',
        ],
        [
            'name' => 'help-circle',
            'label' => 'Pusat Bantuan / FAQ',
            'category' => 'umum',
            'keywords' => 'bantuan panduan tanya jawab faq dokumen tutorial informasi',
        ],
        [
            'name' => 'sparkles',
            'label' => 'Fitur Unggulan / AI',
            'category' => 'umum',
            'keywords' => 'unggulan bintang baru kecerdasan kilau rekomendasi',
        ],
    ],
];
