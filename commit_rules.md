# Aturan Commit — INFORA

Panduan penulisan commit message untuk project INFORA ini. Ikuti aturan ini agar riwayat git rapi, konsisten, dan mudah ditelusuri.

## Bahasa

- **Semua commit message ditulis dalam Bahasa Indonesia** (mengikuti konvensi seluruh kode dan UI di project ini).
- Hindari campur bahasa (Inggris + Indonesia) kecuali istilah teknis yang memang tidak ada padanannya (mis. `fix`, `refactor`, nama class/foreign key).

## Format pesan

Gunakan **Conventional Commits**:

```
<type>(<scope>): <ringkasan>
```

- `<type>` — jenis perubahan (lihat daftar di bawah)
- `<scope>` — bagian yang diubah (opsional, tapi disarankan). Contoh scope: `guru`, `kelas`, `murid`, `mata-pelajaran`, `jadwal-pelajaran`, `sidebar`, `migration`, `route`, `seed`.
- `<ringkasan>` — kalimat pendek, verdikatif, tidak berakhiran titik.
- Baris subjek maksimal **±72 karakter**.

Contoh:

```
feat(guru): tambah pencarian guru via Select2
fix(jadwal-pelajaran): cegah duplikat jadwal di poli dan hari sama
refactor(route): otomatisasi route dari tabel sub_menu
chore(migration): buat 39 migration bersih dari tabel aktif
```

## Tipe (type)

| Type      | Kapan dipakai                                                          |
|-----------|------------------------------------------------------------------------|
| `feat`    | Fitur baru                                                             |
| `fix`     | Perbaikan bug                                                          |
| `refactor`| Ubah struktur kode tanpa ubah perilaku                                 |
| `style`   | Format/rapikan kode (mis. hasil `./dev pint`), tidak ubah logika        |
| `test`    | Tambah/ubah test                                                       |
| `docs`    | Perubahan dokumentasi (README, AGENTS.md, md)                          |
| `chore`   | Tugas rutin: dependency, config, migration, seed, dll.                 |
| `perf`    | Optimasi performa                                                      |
| `build`   | Perubahan build/dependency (composer.json, package.json)               |

> `style` berbeda dari `refactor`: `style` **tidak** mengubah logika sama sekali (hanya formatting, contoh hasil `./dev pint`). `refactor` mengubah struktur tapi perilaku tetap.

## Ringkasan (subjek)

- Mulai dengan **kata kerja** bentuk dasar (imperatif): `tambah`, `hapus`, `perbaiki`, `ubah`, `pindahkan`, `perbarui`, `ganti`, `bersihkan`.
- Fokus **apa dan mengapa**, bukan oke-oke-an.
- Jangan akhiri dengan titik (`.`).

**Contoh benar:**
- `feat: tambah modul Administrasi Manajemen User`
- `fix: atur ulang sequence setelah seeder mengisi ID eksplisit`

**Contoh salah:**
- `perbaiki bug.` ✗ (tidak jelas bug apa, ada titik)
- `update file` ✗ (terlalu umum)
- `fix: fixing the bug.` ✗ (campur bahasa, bukan imperatif)

## Kapan membuat commit

Jangan campur banyak hal dalam satu commit. Satu commit = satu tujuan logis.

Contoh pemisahan yang baik:

```bash
# 1. rapikan dulu kode lama (style)
git add app/Models/User.php
git commit -m "style(model): rapikan format User via pint"

# 2. fitur baru terpisah
git add app/Http/Controllers/Registrasi/Pasien/
git commit -m "feat(pasien): tambah form pendaftaran pasien baru"
```

## Sebelum commit — wajib

1. **Jalankan analisis statis/code style dulu:**
   ```bash
   ./dev pint --dirty --format agent
   ```
   Jalankan formatter ketika ada perubahan PHP. Pada PowerShell gunakan `.\dev.ps1 pint --dirty --format agent`. Formatting yang menjadi bagian perubahan boleh berada dalam commit yang sama.

2. **Periksa apa yang akan di-commit** — jangan sampai ada file tidak diinginkan:
   ```bash
   git status
   git diff
   ```

3. **Jangan commit file rahasia** — `.env` **wajib** di-ignore (mengandung password DB). Jangan pernah `git add .env`.

4. **Uji perubahan perilaku** dengan test terkait (`./dev test --compact <path>` atau `.\dev.ps1 test --compact <path>`). Perubahan dokumentasi, copy, styling, dan layout saja tidak memerlukan test baru atau seluruh suite.

## Langkah commit (ringkas)

```bash
git add <file/kirim>
git commit -m "feat(guru): tambah kolom nip guru otomatis"
git push
```

## Contoh pesan commit nyata

```bash
feat(guru): tambah master guru dengan instalasi json
fix(wilayah): cascade soft-delete provinsi ke kelurahan
refactor(routing): hapus SubMenuRouter, pakai ServiceProvider
style: format ulang seluruh model dengan pint
test(select-option): tambah unit test SelectOption
chore(seed): buat KelasRuangSeeder untuk data kelas awal
build: tambah script composer lint dan format
```

## TypeScript/JS dll.

Commit yang menyentuh `resources/js` mengikuti aturan yang sama (type + scope), mis.:

```
feat(js): tambah initWilayahCascade untuk form murid
fix(select): ganti pencarian murid ke Select2 statis
```

## Catatan tambahan

- Hindari `commit -am` / gabung banyak file tidak relevan.
- Bila perlu konteks lebih (mis. kenapa solusinya begini), bisa ditambah **body** setelah subjek (baris kosong lalu isi detail), format Indonesia juga.
- Konsistenlah; riwayat yang rapi memudahkan `git bisect`, `git log`, dan review PR.
