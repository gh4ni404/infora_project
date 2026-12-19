# Docker Development CLI Wrapper (./dev & dev.ps1)

Aturan ini mengikat seluruh eksekusi perintah pengembang (*development tooling*) dalam proyek INFORA sesuai dengan skrip helper container Docker di root proyek.

Dokumen ini adalah sumber aturan utama untuk tooling. Contoh dalam `AGENTS.md`, aturan domain, dan `commit_rules.md` harus mengikuti helper yang sama. Perintah PHP di dalam kode aplikasi atau container bukan instruksi menjalankan tooling di host.

---

## 1. Larangan Eksekusi CLI Langsung pada Host
1. **Dilarang Menjalankan Tooling Langsung di Host:**
   - Dilarang menjalankan perintah langsung `php artisan ...`, `composer ...`, `npm ...`, `vendor/bin/pest`, `vendor/bin/pint`, atau `mysql` secara langsung di terminal host mesin pengembang.
   - Dilarang menjalankan `docker compose exec` atau `docker compose run` mentah secara manual jika perintah tersebut sudah disediakan oleh helper script.
2. **Kewajiban Menggunakan Skrip Helper Resmi:**
   - **Linux / macOS / WSL:** Wajib menggunakan `./dev <command>`
   - **Windows PowerShell:** Wajib menggunakan `.\dev.ps1 <command>`

---

## 2. Pemetaan Perintah Helper Resmi

| Kategori | Perintah Helper (Linux/WSL) | Perintah Helper (PowerShell) | Eksekusi di Container |
| :--- | :--- | :--- | :--- |
| **Artisan** | `./dev artisan <args>` / `./dev art` | `.\dev.ps1 artisan <args>` | `app` (as `www-data`) |
| **Composer** | `./dev composer <args>` / `./dev comp` | `.\dev.ps1 composer <args>` | `app` (as `www-data`) |
| **NPM** | `./dev npm <args>` | `.\dev.ps1 npm <args>` | `node` |
| **Tes PHP/Pest** | `./dev test <args>` | `.\dev.ps1 test <args>` | `app` (menjalankan `php artisan test`) |
| **Tes JavaScript** | `./dev test-js [args]` | `.\dev.ps1 test-js [args]` | `node` (runner bawaan `node --test`) |
| **Formatter**| `./dev pint <args>` | `.\dev.ps1 pint <args>` | `app` (menjalankan `vendor/bin/pint`) |
| **Build Asset**| `./dev build` | `.\dev.ps1 build` | `node` (menjalankan `npm run build`) |
| **Reset DB** | `./dev fresh` | `.\dev.ps1 fresh` | `app` (`migrate:fresh --seed`) |
| **Cache Clear**| `./dev clear` | `.\dev.ps1 clear` | `app` (`optimize:clear`) |
| **DB Shell** | `./dev mysql` | `.\dev.ps1 mysql` | `app` (`php artisan db`) |
| **Bash Shell** | `./dev bash` | `.\dev.ps1 bash` | `app` (interactive bash as `www-data`) |

---

## 3. Isolasi Hak Akses dan User Container
1. **Eksekusi sebagai `www-data`:**
   - Helper `./dev` dan `.\dev.ps1` secara otomatis mengeksekusi perintah PHP/Artisan/Composer di dalam container `app` menggunakan user non-root `www-data`.
   - Ini mencegah timbulnya konflik kepemilikan file (`permission denied` oleh user `root:root`) pada direktori `storage/` dan `bootstrap/cache/`.
2. **Auto-fallback Container:**
   - Helper secara otomatis mendeteksi apakah container sedang berjalan (`docker compose ps`). Jika belum aktif, skrip akan melakukan `docker compose run --rm` secara transparan.

## 4. Pemeriksaan Terarah
- Periksa versi dengan `./dev composer show --direct`.
- Buat file Laravel dengan `./dev artisan make:<jenis> ... --no-interaction`.
- Jalankan test terkait dengan `./dev test --compact <path>`.
- Jalankan tes perilaku JavaScript dengan `./dev test-js <path>`. Tanpa argumen, helper menjalankan seluruh `tests/**/*.test.js`; opsi Node seperti `--test-name-pattern` ditempatkan sebelum path berkas. Helper meneruskan exit code gagal dari runner.
- Setelah mengubah PHP, jalankan `./dev pint --dirty --format agent`.
- Untuk perubahan dokumentasi atau tampilan saja, tidak perlu menambah test atau menjalankan seluruh suite.
- `./dev fresh` hanya untuk database pengujian terisolasi atau ketika pengguna secara eksplisit meminta reset database kerja.
