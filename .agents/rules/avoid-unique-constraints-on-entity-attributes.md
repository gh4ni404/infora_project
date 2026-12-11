# Hindari Constraint Unique Baru pada Entitas

Sumber aturan utama adalah [migrations.md](../../.ai/rules/migrations.md). Pedoman ini menjelaskan penerapannya pada entitas INFORA.

---

## 1. Rasionalisasi Desain: Mengapa Menghindari Constraint `unique` pada Kolom Teks?
1. **Fleksibilitas Operasional dan Penanganan Data Riil:**
   - Dalam tata kelola sekolah, sering kali terdapat kebutuhan menginput nama entitas yang identik pada konteks atau waktu yang berbeda (misalnya: nama menu yang sama di bawah modul berbeda, nama rombel/jurusan lintas sekolah, atau pembaruan draft).
   - Menetapkan database constraint `unique` pada kolom teks (seperti `name`, `route_name`, `npsn`, `kode`) kerap memicu kegagalan transaksi fatal (*duplicate entry SQL error*) saat pengguna melakukan pengeditan atau restoring data.
2. **Integritas Relasional Berbasis ID & Foreign Key:**
   - Primary Key dan Foreign Key menjaga identitas serta relasi. Keduanya tidak menjamin keunikan kunci bisnis atau kombinasi kolom.

---

## 2. Aturan Perancangan Migrasi & Validasi
1. **Migrasi:**
   - Dilarang menambahkan `->unique()` pada kolom teks entitas administratif (`modules.name`, `menus.name`, `sub_menus.name`, `sub_menus.route_name`, `schools.npsn`).
   - Larangan berlaku pula untuk kunci konfigurasi seperti `system_settings.setting_key` dan kombinasi kolom bisnis/kebijakan baru. Gunakan `->index()` biasa. Constraint yang sudah ada pada migration lama dipertahankan kecuali pengguna meminta perubahan.
   - Untuk pengaturan, gunakan `SystemSetting::setValue()` yang mengambil lock bersama per kunci sebelum `updateOrCreate()`. Semua proses aplikasi yang menyimpan kunci persis sama harus memakai jalur dan store lock yang sama.
   - `updateOrCreate()`, validasi, atau transaksi *delete-and-insert* tanpa serialisasi masih memungkinkan duplikasi saat request bersamaan.
   - Lock aplikasi tidak membatasi SQL langsung atau restore. Restore tidak boleh mensyaratkan index unique setting; jangan menghapus atau menggabungkan nilai duplikat secara otomatis.
   - Gunakan `->index()` jika kolom teks tersebut memerlukan optimasi pencarian / bridging nasional (misal kolom `npsn` pada tabel `schools`).
2. **Validasi Form Request:**
   - Hindari aturan validasi `Rule::unique(...)` pada nama entitas yang membatasi fleksibilitas operasional admin, kecuali diminta secara eksplisit atau dibatasi spesifik per-scope (misal: per `school_id`).
   - Penanganan duplikasi sebaiknya diarahkan pada level peringatan antarmuka pengguna atau scope per unit sekolah.
