# Navigation Architecture, Dynamic Routing & Sidebar Caching

## 1. Model-Driven Cache Invalidation
- Jangan hanya mengandalkan pemanggilan `SidebarCache::flushGlobal()` di dalam Controller. Perubahan data navigasi dapat terjadi via seeder, Tinker, model factories, atau penyesuaian langsung.
- Pastikan model navigasi (`Module`, `Menu`, `SubMenu`) memiliki lifecycle hook `booted()` dengan listener `saved` dan `deleted` yang memanggil `SidebarCache::flushGlobal()`.

## 2. Storage & Cache Permissions
- Hindari menjalankan perintah Artisan menggunakan `sudo` (misal `sudo php artisan ...`). Hal ini menyebabkan file cache di `storage/framework/cache/data/` dimiliki oleh `root:root`.
- Jika proses web server (user non-root) mencoba meng-update atau menaikkan versi cache, PHP akan gagal dengan peringatan `Permission denied` secara semi-senyap, menyebabkan cache basi (*stale cache*) tidak pernah diperbarui.
- Jalankan tooling PHP melalui `./dev` sebagai `www-data`, dengan UID/GID container yang sesuai pengguna pengembang. Jangan menambahkan perintah `sudo` atau mengganti kepemilikan direktori tanpa memeriksa konfigurasi container.

## 3. Dynamic Route Resolution & Under-Development Fallback
- Model `Menu` dan `SubMenu` menggunakan `getRouteUrlAttribute()` dan `resolveRegisteredUrl()`. Rute harus terdaftar dan `dev_progress` harus 100; `dashboard` dan `dashboard.admin` dikecualikan dari syarat progres. Fixture test untuk menu siap pakai harus mencerminkan kondisi ini.
- Jika nama rute tidak ditemukan di `routes/web.php`, sistem secara otomatis mengarahkan tautan ke rute fallback `system.under-development`.
- Jika pengguna mendapati tombol navigasi mengarah ke halaman "Status Fitur: Dalam Tahap Pengembangan" padahal rute baru sudah didaftarkan:
  1. Periksa apakah nama rute di database persis cocok dengan nama rute di `routes/web.php`.
  2. Periksa apakah cache sidebar masih menyimpan nama rute lama karena belum ter-flush.

## 4. Cache Versioning Implementation
- Pembaruan versi harus diserialisasi oleh lock pada cache store yang sama. Pola `get()` lalu `forever()` tanpa lock dapat kehilangan invalidasi saat request berjalan bersamaan.
- Gunakan pola yang diterapkan `SidebarCache::flushGlobal()`:
  ```php
  Cache::lock(self::VERSION_KEY.'_lock', 10)->block(5, function (): void {
      $current = (int) Cache::get(self::VERSION_KEY, 1);
      Cache::forever(self::VERSION_KEY, $current + 1);
  });
  ```
- Verifikasi bahwa store mendukung lock. Store dan lock harus dibagi oleh semua proses yang berbagi cache; `array` hanya untuk proses pengujian tunggal.
- Jangan mengabaikan timeout lock atau kegagalan penulisan cache. Uji request bersamaan dengan store file yang terisolasi dari cache aplikasi.
