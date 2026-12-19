# Panduan Pemasangan SSL/TLS VPS Tanpa Domain

Panduan ini memasang sertifikat IP publik Let’s Encrypt untuk INFORA pada Ubuntu/Debian. Aplikasi sudah berjalan melalui Docker Compose, sedangkan Nginx pada VPS menangani validasi sertifikat dan koneksi HTTPS.

Contoh pemasangan menggunakan IP **43.173.30.218** dengan alamat aplikasi **https://43.173.30.218:8000**. Penerbitan dan simulasi pembaruan telah diverifikasi pada **18 Desember 2026**, menggunakan **Certbot 5.12.1** dan **Nginx VPS 1.24.0**.

## Daftar isi

- [Lingkup dan parameter](#lingkup-dan-parameter)
- [1. Periksa VPS dan buat cadangan](#1-periksa-vps-dan-buat-cadangan)
- [2. Siapkan Certbot dan jalur validasi](#2-siapkan-certbot-dan-jalur-validasi)
- [3. Terbitkan sertifikat IP](#3-terbitkan-sertifikat-ip)
- [4. Siapkan HTTPS di Nginx VPS](#4-siapkan-https-di-nginx-vps)
- [5. Pindahkan koneksi Docker dan aktifkan HTTPS](#5-pindahkan-koneksi-docker-dan-aktifkan-https)
- [6. Sesuaikan Laravel dan aset produksi](#6-sesuaikan-laravel-dan-aset-produksi)
- [7. Pasang pembaruan otomatis](#7-pasang-pembaruan-otomatis)
- [8. Verifikasi setelah pemasangan](#8-verifikasi-setelah-pemasangan)
- [9. Perawatan dan pemasangan berikutnya](#9-perawatan-dan-pemasangan-berikutnya)
- [10. Pemecahan masalah](#10-pemecahan-masalah)
- [11. Pengembalian sementara ke HTTP](#11-pengembalian-sementara-ke-http)
- [Referensi](#referensi)

## Lingkup dan parameter

Jalankan perintah melalui terminal SSH VPS menggunakan Bash. Folder proyek harus berisi [docker-compose.yml](../../docker-compose.yml), [konfigurasi Nginx Docker](../../docker/nginx/default.conf), `.env`, dan [helper dev](../../dev).

| Parameter | Nilai contoh | Kegunaan |
| --- | --- | --- |
| Folder proyek | `~/infora_project` | Tempat menjalankan perintah Compose dan `./dev` |
| IP publik | `43.173.30.218` | Identitas pada sertifikat |
| Port HTTP publik | `80` | Validasi HTTP-01 dan pembaruan sertifikat |
| Port HTTPS publik | `8000` | Akses browser ke INFORA |
| Koneksi internal Docker | `127.0.0.1:18000` | Tujuan reverse proxy Nginx VPS |
| Nama sertifikat | `infora-ip` | Nama direktori dan target pembaruan Certbot |
| Webroot validasi | `/srv/infora-acme` | Berkas tantangan Let’s Encrypt |
| Konfigurasi dan sertifikat | `/etc/letsencrypt-infora-ip` | Akun, renewal, live, dan archive |
| Data kerja Certbot | `/var/lib/letsencrypt-infora-ip` | Data kerja dan penanda reload |
| Log Certbot | `/var/log/letsencrypt-infora-ip` | Pemeriksaan kegagalan penerbitan/pembaruan |

Untuk VPS dengan IP atau port berbeda, sesuaikan seluruh alamat, konfigurasi Nginx, `.env`, dan perintah pemeriksaan yang menggunakan nilai tersebut. Sertifikat memuat **IP tanpa port**; port 8000 diatur oleh Nginx.

```mermaid
flowchart LR
    Browser["Browser"] -->|"HTTPS :8000"| VPS["Nginx VPS"]
    LE["Let’s Encrypt"] -->|"HTTP-01 :80"| VPS
    VPS -->|"HTTP 127.0.0.1:18000"| Web["Nginx Docker :80"]
    Web -->|"FastCGI app:9000"| PHP["PHP-FPM / Laravel"]
```

Profil `shortlived` Let’s Encrypt memiliki masa berlaku **160 jam**, sekitar 6 hari 16 jam, pada saat panduan ini diverifikasi. Periksa tanggal aktual melalui `openssl -dates` dan selesaikan pemasangan timer pembaruan.

Certbot berjalan dalam container tersendiri dengan direktori konfigurasi terpisah. Cara ini juga dapat digunakan pada VPS yang memiliki Certbot lama untuk situs lain. Contoh VPS sebelumnya memiliki Certbot 2.9.0; penerbitan IP dilakukan menggunakan image Docker Certbot 5.12.1.

## 1. Periksa VPS dan buat cadangan

### 1.1 Masuk ke folder proyek

Hubungkan terminal ke VPS menggunakan akun SSH Anda, misalnya:

```bash
ssh ubuntu@43.173.30.218
```

Setelah masuk ke VPS:

```bash
cd ~/infora_project
pwd
```

Jika prompt terminal sudah berakhiran `:~/infora_project$`, Anda sudah berada di folder yang sesuai.

### 1.2 Periksa layanan dan port

```bash
sudo docker --version
sudo docker compose version
sudo nginx -v
sudo ss -ltnp '( sport = :80 or sport = :8000 or sport = :18000 )'
sudo nginx -T 2>/dev/null | grep -nE 'configuration file|listen|server_name|well-known/acme-challenge'
```

Salin perintah filter `nginx -T` sebagai satu baris. Pada pemasangan awal, port 8000 biasanya dilayani `docker-proxy` dan port 18000 harus tersedia.

Panduan ini menggunakan **Nginx VPS pada port 80**, termasuk ketika Nginx tersebut sudah melayani domain lain. Tambahkan virtual host khusus IP; jangan memindahkan port 80 ke container INFORA.

Jika Nginx belum terpasang dan port 80 tersedia:

```bash
sudo apt update
sudo apt install -y nginx
sudo systemctl enable --now nginx
```

Jika port 80 dipakai Apache atau layanan selain Nginx VPS, sesuaikan layanan tersebut untuk melayani webroot HTTP-01 sebelum menggunakan konfigurasi dalam panduan ini.

Jika HTTPS INFORA dan timer sudah aktif, lanjutkan ke [perawatan dan pemasangan berikutnya](#9-perawatan-dan-pemasangan-berikutnya).

### 1.3 Periksa akses firewall

Port **80/TCP** dan **8000/TCP** harus diizinkan pada firewall/security group penyedia VPS. Port 80 harus tetap dapat diakses untuk pembaruan.

Jika UFW digunakan:

```bash
sudo ufw status
sudo ufw allow 80/tcp
sudo ufw allow 8000/tcp
```

Port 18000 akan diikat ke `127.0.0.1`, sehingga koneksi backend hanya tersedia pada VPS.

### 1.4 Buat cadangan konfigurasi awal

```bash
INFORA_TLS_BACKUP_DIR="/root/infora-before-https-$(date +%Y%m%d-%H%M%S)"
sudo mkdir -m 700 "$INFORA_TLS_BACKUP_DIR"
sudo cp -a docker-compose.yml "$INFORA_TLS_BACKUP_DIR/"
sudo cp -a docker/nginx/default.conf "$INFORA_TLS_BACKUP_DIR/"
sudo cp -a .env "$INFORA_TLS_BACKUP_DIR/"
printf 'Cadangan konfigurasi: %s\n' "$INFORA_TLS_BACKUP_DIR"
```

Catat lokasi cadangan. Variabel shell hanya tersedia dalam sesi terminal tersebut. Cadangan `.env` disimpan di luar repositori karena berisi konfigurasi privat.

## 2. Siapkan Certbot dan jalur validasi

### 2.1 Siapkan direktori dan image

```bash
sudo mkdir -p /srv/infora-acme/.well-known/acme-challenge
sudo mkdir -p /etc/letsencrypt-infora-ip
sudo mkdir -p /var/lib/letsencrypt-infora-ip
sudo mkdir -p /var/log/letsencrypt-infora-ip
sudo docker pull certbot/certbot:latest
sudo docker run --rm certbot/certbot:latest --version
```

Versi yang telah digunakan pada pemasangan ini adalah `certbot 5.12.1`. Gunakan image yang mendukung `--ip-address` dan `--required-profile`.

### 2.2 Buat virtual host HTTP khusus IP

```bash
sudo tee /etc/nginx/sites-available/infora-ip-http >/dev/null <<'NGINX'
server {
    listen 80;
    listen [::]:80;
    server_name 43.173.30.218;

    location ^~ /.well-known/acme-challenge/ {
        root /srv/infora-acme;
        default_type text/plain;
        try_files $uri =404;
    }

    location / {
        return 404;
    }
}
NGINX

sudo ln -s /etc/nginx/sites-available/infora-ip-http /etc/nginx/sites-enabled/infora-ip-http
sudo nginx -t
```

Jika symlink sudah ada pada pengulangan pemasangan, periksa:

```bash
readlink /etc/nginx/sites-enabled/infora-ip-http
```

Targetnya harus `/etc/nginx/sites-available/infora-ip-http`. Setelah `nginx -t` berhasil:

```bash
sudo systemctl reload nginx
```

Blok `server_name` khusus IP memungkinkan situs lain tetap memakai virtual host domain masing-masing. Respons 404 pada halaman utama port 80 sesuai dengan konfigurasi ini; berkas validasi berada pada jalur khusus.

### 2.3 Uji jalur validasi

```bash
printf 'infora-acme-ok\n' | sudo tee /srv/infora-acme/.well-known/acme-challenge/check.txt >/dev/null
curl -fsS http://43.173.30.218/.well-known/acme-challenge/check.txt
```

Hasil yang diharapkan:

```text
infora-acme-ok
```

Buka alamat tersebut melalui browser pada perangkat di luar VPS juga. Lanjutkan penerbitan setelah jalur validasi dapat diakses.

## 3. Terbitkan sertifikat IP

Perintah `read` meminta email akun Let’s Encrypt dan menyimpan jawaban untuk perintah berikutnya:

```bash
read -r -p 'Masukkan email Anda: ' INFORA_TLS_EMAIL

sudo docker run --rm \
    -v /etc/letsencrypt-infora-ip:/etc/letsencrypt \
    -v /var/lib/letsencrypt-infora-ip:/var/lib/letsencrypt \
    -v /var/log/letsencrypt-infora-ip:/var/log/letsencrypt \
    -v /srv/infora-acme:/var/www/letsencrypt \
    certbot/certbot:latest certonly \
    --webroot \
    --webroot-path /var/www/letsencrypt \
    --ip-address 43.173.30.218 \
    --required-profile shortlived \
    --preferred-challenges http \
    --cert-name infora-ip \
    --email "$INFORA_TLS_EMAIL" \
    --agree-tos \
    --non-interactive
```

`--agree-tos` menyetujui ketentuan layanan Let’s Encrypt. `--required-profile shortlived` memilih profil yang mendukung sertifikat IP.

Lanjutkan setelah muncul **`Successfully received certificate`**. Periksa identitas dan masa berlaku:

```bash
sudo openssl x509 \
    -in /etc/letsencrypt-infora-ip/live/infora-ip/cert.pem \
    -noout -dates -ext subjectAltName
```

`Subject Alternative Name` harus memuat `IP Address:43.173.30.218`.

| Lokasi dalam output container | Lokasi sebenarnya pada VPS |
| --- | --- |
| `/etc/letsencrypt/live/infora-ip/fullchain.pem` | `/etc/letsencrypt-infora-ip/live/infora-ip/fullchain.pem` |
| `/etc/letsencrypt/live/infora-ip/privkey.pem` | `/etc/letsencrypt-infora-ip/live/infora-ip/privkey.pem` |

Gunakan lokasi **VPS** pada konfigurasi Nginx VPS. Sertifikat dan private key disimpan di luar repositori.

## 4. Siapkan HTTPS di Nginx VPS

Buat berkas HTTPS terlebih dahulu. Aktivasinya dilakukan setelah Docker melepaskan port 8000.

```bash
sudo tee /etc/nginx/sites-available/infora-ip-https >/dev/null <<'NGINX'
server {
    listen 8000 ssl;
    listen [::]:8000 ssl;
    server_name 43.173.30.218;

    ssl_certificate /etc/letsencrypt-infora-ip/live/infora-ip/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt-infora-ip/live/infora-ip/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;

    client_max_body_size 250M;
    error_page 497 =301 https://43.173.30.218:8000$request_uri;

    location / {
        proxy_pass http://127.0.0.1:18000;
        proxy_http_version 1.1;
        proxy_set_header Host $http_host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-Port 8000;
        proxy_read_timeout 300s;
        proxy_send_timeout 300s;
    }
}
NGINX
```

`Host $http_host` mempertahankan port publik pada permintaan ke backend. `error_page 497` mengarahkan permintaan HTTP yang masuk ke port TLS menuju HTTPS.

## 5. Pindahkan koneksi Docker dan aktifkan HTTPS

Siapkan seluruh perubahan sebelum menjalankan rekreasi container. Pada tahap perpindahan, akses aplikasi dapat terputus sementara sampai Nginx VPS mengambil port 8000.

### 5.1 Teruskan informasi HTTPS ke PHP

```bash
nano docker/nginx/default.conf
```

Tambahkan blok berikut pada awal berkas, **di luar dan sebelum `server {`**:

```nginx
map $http_x_forwarded_proto $infora_https {
    default "";
    https on;
}
```

Dalam blok `location ~ \.php$`, tambahkan tepat setelah `include fastcgi_params;`:

```nginx
fastcgi_param HTTPS $infora_https if_not_empty;
```

Nginx VPS mengakhiri koneksi TLS, kemudian meneruskan HTTP ke Docker. Pengaturan ini membuat Laravel mengenali koneksi publik sebagai HTTPS.

### 5.2 Ubah pemetaan port layanan web

```bash
nano docker-compose.yml
```

Pada layanan `web:`, ganti bagian `ports:` menjadi:

```yaml
    ports:
      - "127.0.0.1:18000:80"
```

Port 8000 kemudian dapat digunakan Nginx VPS, sedangkan backend Docker tersedia di loopback port 18000.

### 5.3 Periksa dan terapkan

```bash
sudo docker compose config --quiet
sudo docker compose run --rm --no-deps web nginx -t
```

Lanjutkan jika pemeriksaan berhasil:

```bash
sudo ./dev up --force-recreate --no-deps web
curl -I http://127.0.0.1:18000
```

Respons backend `200` atau pengalihan `302` dapat diterima. Jika backend gagal diakses, periksa log sebelum melanjutkan:

```bash
sudo ./dev logs web
sudo ./dev logs app
```

Aktifkan konfigurasi HTTPS yang telah dibuat:

```bash
sudo ln -s /etc/nginx/sites-available/infora-ip-https /etc/nginx/sites-enabled/infora-ip-https
sudo nginx -t
```

Jika symlink sudah ada, periksa targetnya dengan `readlink` seperti pada konfigurasi HTTP. Setelah `nginx -t` berhasil:

```bash
sudo systemctl reload nginx
curl -I https://43.173.30.218:8000
```

Gunakan alamat lengkap dengan **`:8000`**. Akses HTTPS tanpa port menggunakan port 443, yang dapat melayani sertifikat dan situs lain.

## 6. Sesuaikan Laravel dan aset produksi

### 6.1 Perbarui konfigurasi aplikasi

```bash
nano .env
```

Sesuaikan:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://43.173.30.218:8000
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null
```

`APP_URL` diubah setelah HTTPS aktif pada Nginx. Mengubah `.env` saja tidak membuat listener HTTP menjadi HTTPS. Port backend pada panduan ini ditentukan langsung oleh pemetaan `127.0.0.1:18000:80` di Compose.

### 6.2 Gunakan aset hasil build

```bash
sudo ./dev artisan config:clear --no-interaction
sudo ./dev build
sudo docker compose stop node

if [ -f public/hot ]; then
    sudo mv public/hot "$INFORA_TLS_BACKUP_DIR/hot"
fi

sudo ./dev artisan config:cache --no-interaction
```

Jika memakai sesi SSH baru, isi kembali `INFORA_TLS_BACKUP_DIR` dengan lokasi cadangan yang telah dibuat sebelum menjalankan pemindahan `public/hot`.

Container `node` menjalankan Vite HMR pada konfigurasi proyek. Mode produksi menggunakan manifest hasil build dan tidak boleh merujuk ke server HMR HTTP.

Untuk menyalakan aplikasi di VPS berikutnya:

```bash
sudo ./dev up app web
```

## 7. Pasang pembaruan otomatis

Pembaruan menggunakan Certbot Docker dengan direktori yang sama seperti saat penerbitan. Skrip memuat ulang **Nginx VPS**, karena Nginx VPS yang membaca sertifikat.

### 7.1 Buat skrip pembaruan

```bash
sudo tee /usr/local/sbin/infora-ip-renew >/dev/null <<'SH'
#!/bin/sh
set -eu

/usr/bin/docker run --rm \
    -v /etc/letsencrypt-infora-ip:/etc/letsencrypt \
    -v /var/lib/letsencrypt-infora-ip:/var/lib/letsencrypt \
    -v /var/log/letsencrypt-infora-ip:/var/log/letsencrypt \
    -v /srv/infora-acme:/var/www/letsencrypt \
    certbot/certbot:latest renew \
    --cert-name infora-ip \
    --non-interactive \
    --deploy-hook 'touch /var/lib/letsencrypt/infora-reload-nginx' \
    "$@"

if [ -f /var/lib/letsencrypt-infora-ip/infora-reload-nginx ]; then
    /usr/sbin/nginx -t
    /usr/bin/systemctl reload nginx
    /bin/rm /var/lib/letsencrypt-infora-ip/infora-reload-nginx
fi
SH

sudo chmod 750 /usr/local/sbin/infora-ip-renew
```

Deploy hook membuat penanda hanya setelah pembaruan berhasil. Skrip VPS memeriksa konfigurasi dan menjalankan reload, lalu menghapus penanda. Jika pemeriksaan atau reload gagal, penanda tetap tersedia untuk diproses pada pelaksanaan berikutnya.

### 7.2 Uji pembaruan dan deploy hook

```bash
sudo /usr/local/sbin/infora-ip-renew --dry-run --run-deploy-hooks
```

Hasil yang diharapkan:

```text
Congratulations, all simulated renewals succeeded:
  /etc/letsencrypt/live/infora-ip/fullchain.pem (success)
nginx: the configuration file /etc/nginx/nginx.conf syntax is ok
nginx: configuration file /etc/nginx/nginx.conf test is successful
```

Simulasi menggunakan server staging. Sertifikat produksi yang aktif tetap digunakan ketika hook memuat ulang Nginx. Selesaikan kesalahan simulasi sebelum mengandalkan timer pembaruan.

### 7.3 Buat service dan timer

```bash
sudo tee /etc/systemd/system/infora-ip-renew.service >/dev/null <<'UNIT'
[Unit]
Description=Pembaruan sertifikat IP INFORA
Wants=network-online.target
After=network-online.target docker.service
Requires=docker.service

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/infora-ip-renew
UNIT

sudo tee /etc/systemd/system/infora-ip-renew.timer >/dev/null <<'UNIT'
[Unit]
Description=Periksa sertifikat IP INFORA dua kali sehari

[Timer]
OnCalendar=*-*-* 00,12:00:00
RandomizedDelaySec=1800
Persistent=true
Unit=infora-ip-renew.service

[Install]
WantedBy=timers.target
UNIT

sudo systemctl daemon-reload
sudo systemctl enable --now infora-ip-renew.timer
sudo systemctl start infora-ip-renew.service
```

Timer memeriksa sekitar dua kali sehari mengikuti zona waktu VPS, dengan penundaan acak maksimal 30 menit. Certbot memperbarui hanya ketika sertifikat sudah mendekati masa berakhir. `Persistent=true` menangani jadwal yang terlewat ketika timer tidak aktif.

### 7.4 Periksa penjadwalan

```bash
sudo systemctl is-enabled infora-ip-renew.timer
sudo systemctl is-active infora-ip-renew.timer
sudo systemctl list-timers --all infora-ip-renew.timer --no-pager
sudo systemctl status infora-ip-renew.service --no-pager
sudo journalctl -u infora-ip-renew.service -n 60 --no-pager
```

Timer harus menunjukkan `enabled`, `active`, dan jadwal `NEXT`. Service `oneshot` dapat berstatus `inactive` setelah selesai; hasil proses harus `status=0/SUCCESS`.

Pesan `Certificate not yet due for renewal`, `No renewals were attempted`, dan `No hooks were run` normal ketika sertifikat belum perlu diperbarui. Timer ini mengelola direktori IP tersendiri; timer Certbot untuk situs lain tetap menggunakan konfigurasinya masing-masing.

## 8. Verifikasi setelah pemasangan

### 8.1 Periksa jaringan, sertifikat, dan respons aplikasi

```bash
sudo ss -ltnp '( sport = :8000 or sport = :18000 )'
curl -I https://43.173.30.218:8000
sudo openssl x509 \
    -in /etc/letsencrypt-infora-ip/live/infora-ip/cert.pem \
    -noout -dates -ext subjectAltName
```

Hasil yang diharapkan:

| Pemeriksaan | Hasil |
| --- | --- |
| Port 8000 | Dilayani `nginx` pada VPS |
| Port 18000 | Dilayani Docker pada `127.0.0.1` |
| Validasi TLS | `curl` berhasil tanpa `-k` |
| Respons tamu | `302` menuju `https://43.173.30.218:8000/login`, atau respons aplikasi yang sesuai |
| Cookie | Memiliki atribut `secure` |
| Sertifikat | SAN memuat IP yang digunakan dan masa berlaku belum habis |
| Timer | `enabled`, `active`, dan `NEXT` terisi |
| Simulasi pembaruan | Semua simulasi berhasil dan pemeriksaan/reload Nginx tidak menghasilkan error |

### 8.2 Periksa melalui browser

1. Buka **https://43.173.30.218:8000** dan pastikan tidak ada peringatan sertifikat.
2. Muat ulang halaman dengan `Ctrl+Shift+R`, lalu masuk ke aplikasi.
3. Pastikan CSS, JavaScript, gambar, dan tautan aplikasi dimuat melalui HTTPS.
4. Coba **Mulai Kamera** pada absensi QR/wajah dan izinkan kamera ketika browser meminta.
5. Periksa log browser jika aset diblokir atau kamera masih gagal.

HTTPS menyediakan konteks aman bagi browser. Akses kamera tetap membutuhkan dukungan perangkat dan izin situs pada browser.

## 9. Perawatan dan pemasangan berikutnya

### 9.1 Pemeriksaan rutin

```bash
sudo systemctl list-timers --all infora-ip-renew.timer --no-pager
sudo journalctl -u infora-ip-renew.service --since '2 days ago' --no-pager
sudo openssl x509 \
    -in /etc/letsencrypt-infora-ip/live/infora-ip/cert.pem \
    -noout -dates
```

Pantau kegagalan karena masa berlaku sertifikat IP pendek. Pertahankan akses publik port 80, konfigurasi `infora-ip-http`, webroot `/srv/infora-acme`, dan direktori Certbot.

### 9.2 Setelah pembaruan kode aplikasi

Pertahankan pemetaan Docker `127.0.0.1:18000:80` dan konfigurasi penerusan HTTPS pada Nginx Docker ketika menyelaraskan perubahan repositori. Kemudian:

```bash
sudo ./dev build
sudo ./dev up app web
sudo ./dev artisan config:clear --no-interaction
sudo ./dev artisan config:cache --no-interaction
curl -I https://43.173.30.218:8000
```

Jika Vite HMR sebelumnya diaktifkan lagi, ulangi penghentian container `node` dan pemindahan `public/hot` pada [langkah aset produksi](#62-gunakan-aset-hasil-build).

Pembaruan kode tidak memerlukan penerbitan ulang sertifikat yang masih valid. Perubahan konfigurasi HTTPS atau image Certbot perlu diikuti pemeriksaan `nginx -t` dan simulasi pembaruan.

### 9.3 Setelah pembaruan image Certbot

```bash
sudo docker pull certbot/certbot:latest
sudo docker run --rm certbot/certbot:latest --version
sudo /usr/local/sbin/infora-ip-renew --dry-run --run-deploy-hooks
```

Periksa dokumentasi versi baru jika dukungan opsi atau profil berubah. Timer memakai image yang tersedia pada VPS.

### 9.4 Cadangkan sertifikat dan konfigurasi SSL

Cadangkan seluruh direktori Certbot agar akun, konfigurasi renewal, arsip, dan symlink sertifikat ikut tersimpan:

```bash
INFORA_SSL_ARCHIVE="/root/infora-ssl-$(date +%Y%m%d-%H%M%S).tar.gz"
sudo tar -czf "$INFORA_SSL_ARCHIVE" -C / \
    etc/letsencrypt-infora-ip \
    etc/nginx/sites-available/infora-ip-http \
    etc/nginx/sites-available/infora-ip-https \
    usr/local/sbin/infora-ip-renew \
    etc/systemd/system/infora-ip-renew.service \
    etc/systemd/system/infora-ip-renew.timer
sudo chmod 600 "$INFORA_SSL_ARCHIVE"
printf 'Cadangan SSL: %s\n' "$INFORA_SSL_ARCHIVE"
```

Arsip ini berisi private key. Simpan di tempat privat dan jangan masukkan ke Git. Simpan juga cadangan konfigurasi Compose, Nginx Docker, dan `.env` di luar repositori.

### 9.5 Pada reboot, pemulihan, atau VPS baru

- Setelah reboot, periksa Nginx, Docker, timer, respons HTTPS, dan akses backend. Jalankan `sudo ./dev up app web` jika container aplikasi belum berjalan.
- Untuk pemulihan pada IP yang sama, pulihkan seluruh direktori Certbot beserta konfigurasi Nginx dan timer. Buat kembali symlink situs, periksa `nginx -t`, jalankan `systemctl daemon-reload`, aktifkan timer, lalu uji pembaruan.
- Untuk pemasangan pada IP berbeda, sesuaikan IP pada konfigurasi, `.env`, dan perintah penerbitan. Sertifikat lama terikat pada IP sebelumnya; terbitkan sertifikat untuk IP baru dan periksa SAN.
- Setelah perubahan firewall atau jaringan VPS, periksa kembali jalur validasi HTTP-01 dari luar VPS.

## 10. Pemecahan masalah

| Gejala | Penyebab yang diperiksa | Tindakan |
| --- | --- | --- |
| `ERR_SSL_PROTOCOL_ERROR` pada port 8000 | Port masih dilayani HTTP Docker | Periksa `ss`; pastikan Docker memakai loopback 18000 dan Nginx VPS memakai `listen 8000 ssl` |
| Sertifikat tidak cocok ketika membuka IP tanpa port | Browser memakai port 443 dan menerima sertifikat situs lain | Buka alamat lengkap `https://43.173.30.218:8000` |
| Validasi HTTP-01 timeout | Port 80 tidak dapat diakses dari internet | Periksa firewall VPS, security group, dan listener Nginx |
| Jalur validasi menghasilkan 404 | Webroot, virtual host IP, atau lokasi berkas tidak sesuai | Ulangi pemeriksaan `check.txt` dan pastikan `root /srv/infora-acme` |
| `Address already in use` pada 8000 | Docker belum melepaskan port publik | Periksa pemetaan Compose dan rekreasi layanan `web` |
| `502 Bad Gateway` | Backend `127.0.0.1:18000` atau PHP-FPM gagal | Periksa `curl -I http://127.0.0.1:18000`, lalu log `web` dan `app` |
| Tautan/login kembali ke HTTP atau cookie bermasalah | Informasi HTTPS belum diteruskan atau cache `.env` usang | Periksa header proxy, `map`, parameter FastCGI HTTPS, `APP_URL`, dan cache konfigurasi |
| Aset diblokir sebagai mixed content | Halaman masih merujuk Vite HMR HTTP atau URL aset HTTP | Build aset, hentikan `node`, pindahkan `public/hot`, lalu periksa URL aset |
| `unrecognized arguments: --ip-address` | Certbot yang dipanggil terlalu lama | Gunakan image Docker yang sudah diperiksa versinya |
| `File exists` ketika membuat symlink situs | Symlink sudah dibuat | Periksa dengan `readlink`; lanjutkan jika targetnya sesuai |
| Tampilan `(END)` dan perintah berikutnya belum berjalan | Output dibuka pada pager | Tekan `q`, kemudian jalankan perintah berikutnya; gunakan `--no-pager` |
| `No renewals were attempted` atau `No hooks were run` | Sertifikat belum perlu diperbarui | Periksa jadwal timer; gunakan `--dry-run --run-deploy-hooks` untuk pengujian |
| Timer disabled, inactive, atau tidak ada jadwal | Unit belum dimuat/diaktifkan | Jalankan `daemon-reload`, `enable --now`, lalu periksa log |
| Simulasi berhasil tetapi reload Nginx gagal | Konfigurasi Nginx atau proses reload bermasalah | Periksa `sudo nginx -t` dan jurnal; penanda reload tetap tersimpan sampai skrip berhasil |
| Kamera gagal meskipun HTTPS valid | Izin browser, perangkat, atau kamera sedang digunakan | Periksa izin Kamera pada situs dan penggunaan perangkat oleh aplikasi lain |

Perintah pemeriksaan:

```bash
sudo nginx -t
sudo journalctl -u nginx -n 60 --no-pager
sudo journalctl -u infora-ip-renew.service -n 60 --no-pager
sudo tail -n 80 /var/log/letsencrypt-infora-ip/letsencrypt.log
sudo ./dev logs web
sudo ./dev logs app
```

Jika log pembaruan menyatakan sukses tetapi sertifikat yang disajikan masih lama, periksa penanda reload dan jalankan kembali skrip. Bandingkan tanggal sertifikat berkas dengan sertifikat yang disajikan:

```bash
sudo ls -l /var/lib/letsencrypt-infora-ip/infora-reload-nginx
sudo /usr/local/sbin/infora-ip-renew
openssl s_client -connect 43.173.30.218:8000 </dev/null 2>/dev/null | openssl x509 -noout -dates
```

## 11. Pengembalian sementara ke HTTP

Gunakan cadangan **sebelum** pemindahan ke HTTPS. Pilih direktori cadangan yang sesuai:

```bash
sudo find /root -maxdepth 1 -type d -name 'infora-before-https-*'
read -r -p 'Lokasi cadangan sebelum HTTPS: ' INFORA_TLS_BACKUP_DIR
```

Nonaktifkan virtual host HTTPS INFORA dan periksa konfigurasi:

```bash
sudo unlink /etc/nginx/sites-enabled/infora-ip-https
sudo nginx -t
```

Setelah pemeriksaan berhasil:

```bash
sudo systemctl reload nginx
sudo ss -ltnp '( sport = :8000 )'
```

Pastikan Nginx telah melepaskan port 8000 sebelum mengembalikan pemetaan Docker:

```bash
sudo cp -a "$INFORA_TLS_BACKUP_DIR/docker-compose.yml" docker-compose.yml
sudo cp -a "$INFORA_TLS_BACKUP_DIR/default.conf" docker/nginx/default.conf
sudo cp -a "$INFORA_TLS_BACKUP_DIR/.env" .env
sudo ./dev up --force-recreate --no-deps web
sudo ./dev artisan config:clear --no-interaction
curl -I http://43.173.30.218:8000
```

Jika perlu, hapus cookie situs pada browser dan masuk kembali agar cookie `Secure` dari penggunaan HTTPS tidak mengganggu sesi HTTP.

Jalur validasi dan sertifikat tetap dapat digunakan untuk mengaktifkan HTTPS kembali. Jika SSL INFORA dihentikan secara permanen, nonaktifkan hanya timer INFORA:

```bash
sudo systemctl disable --now infora-ip-renew.timer
```

## Referensi

- [Let’s Encrypt — Getting Started](https://letsencrypt.org/getting-started/)
- [Let’s Encrypt — Profil shortlived dan sertifikat IP](https://letsencrypt.org/docs/profiles/#shortlived)
- [Certbot — Pemasangan](https://eff-certbot.readthedocs.io/en/stable/install.html)
- [Certbot — Penerbitan, webroot, dan pembaruan](https://eff-certbot.readthedocs.io/en/stable/using.html)
- [Panduan troubleshooting proyek](TROUBLESHOOTING.md)
- [README utama dan pemasangan aplikasi](../../README.md)
