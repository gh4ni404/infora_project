# Sinkronisasi Migration dan Pemulihan Cadangan

Sumber aturan utama adalah [migrations.md](../../.ai/rules/migrations.md).

## 1. Pertahankan Riwayat Migration
- Buat migration baru untuk perubahan skema yang sudah digunakan di lingkungan bersama atau produksi.
- Perubahan in-place hanya berlaku pada migration lokal yang belum dibagikan dan sesuai cakupan yang disepakati.
- Jangan mengganti nama atau timestamp migration yang sudah dijalankan.

## 2. Menghindari `migrate:fresh` yang Menghilangkan Data Pengguna
- Dilarang keras menyarankan atau mengeksekusi `migrate:fresh` jika pengguna telah memiliki data kerja (menu, sub-menu, hak akses, template, atau data master sekolah) di database, kecuali diminta secara eksplisit oleh pengguna.
- Menghormati progres pengguna adalah prioritas utama.

## 3. Skema dan Riwayat Setelah Restore
- Ketika sistem menjalankan pemulihan (*restore*) dari file SQL/ZIP cadangan:
  1. Tabel `migrations` di database ikut tertimpa ke kondisi saat cadangan tersebut dibuat.
  2. Jika ada migrasi baru setelah tanggal backup tersebut, status migrasi akan menjadi `Pending`.
  3. Jika tabel atau kolom sudah ada tetapi riwayat pembentuknya hilang, migration akan berbenturan dengan skema.
  4. Aplikasi dapat mengalami error fatal (misal `Unknown column 'is_master_enabled'`) saat perintah sistem seperti `./dev clear` dipanggil sebelum migrasi dieksekusi.
- **Jangan Menyamarkan Konflik Skema**:
  - Jangan mewajibkan `hasTable()` atau `hasColumn()` pada semua migration. `return` di dalam `up()` tetap dicatat sebagai sukses, sehingga rollback dapat menghapus data dari backup.
  - Guard hanya boleh dipakai pada perbaikan yang memiliki cakupan dan kepemilikan perubahan jelas; `down()` hanya membalik perubahan milik migration tersebut.
- **Otomatisasi Sinkronisasi Pasca Restore**:
  - Periksa riwayat sebelum menjalankan migration pending. Tolak tabel atau kolom milik migration ber-guard yang sudah ada tanpa catatan pembentuknya; jangan mengadopsinya ke batch rollback baru.
  - Jalankan migration, periksa exit code, dan biarkan exception diteruskan sebagai kegagalan restore.
  - Panggil `SidebarCache::flushGlobal()` setelah sinkronisasi berhasil, baik untuk SQL maupun ZIP.
  - MySQL/MariaDB melakukan implicit commit pada DDL. Jangan menjanjikan restore atomik atau menganggap seluruh perubahan dapat dibatalkan oleh transaksi.
- **Prosedur Sinkronisasi Aman Manual (Non-Destructive)**:
  - Cocokkan backup, versi aplikasi, dan riwayat migration dari backup yang sama.
  - Verifikasi kolom, tipe, default, index, dan constraint yang diharapkan sebelum merekonsiliasi catatan yang hilang.
  - Jangan melakukan bulk mark-as-ran atau mengubah catatan hanya agar status menjadi `Ran`.
  - Gunakan migration perbaikan maju untuk perbedaan skema; jangan rollback migration yang mengadopsi tabel atau kolom berisi data hasil restore.

## 4. Standar Eksekusi Perintah
- Selalu gunakan perintah helper `./dev artisan ...` sesuai lingkungan Docker proyek, bukan perintah langsung pada host atau docker exec mentah.

