# Layanan TTE RSJ Sambang Lihum

Aplikasi web untuk pegawai RSJ Sambang Lihum mengusulkan **penerbitan TTE**,
**perpanjangan TTE**, dan **melaporkan masalah TTE** lewat form publik
(tanpa login, dilindungi Cloudflare Turnstile). Semua kiriman masuk ke
dashboard admin; usulan penerbitan/perpanjangan diteruskan ke Dinas
Komunikasi dan Informatika Provinsi Kalimantan Selatan dengan surat resmi
yang digenerate sistem (PDF + DOCX, placeholder SRIKANDI dipertahankan:
`${tanggal_naskah}`, `${nomor_naskah}`, `${ttd_pengirim}`,
`${nama_pengirim}`, `${nip_pengirim}`).

Domain rencana: **tte.sambanglihum.com** (pemasangan DNS/HTTPS oleh IT).

## Fitur

- Form publik 3 layanan + Turnstile (verifikasi di server) + rate limit.
- Isian penerbitan/perpanjangan: NIP, NIK, nama, jabatan terakhir,
  pangkat/golongan (teks bebas), file KTP, file SK jabatan terakhir,
  nomor WhatsApp, dan opsi "dijalankan orang lain/bawahan" (nama admin + SK admin).
- Laporan masalah: kategori, uraian, lampiran opsional (tanpa NIK/KTP).
- File hanya PDF/JPG/PNG maks 2 MB, isi file diperiksa; foto besar
  dikompres otomatis di browser pemohon.
- Kode tiket + NIP untuk cek status; duplikat usulan aktif ditolak.
- Dashboard admin (satu akun): statistik, daftar + saring + cari,
  detail, koreksi data, ubah status, riwayat, tombol WhatsApp template,
  ekspor Excel, arsip surat, pengaturan Turnstile/Telegram.
- Generate surat kolektif/per pemohon dari template bersih di `templates/`
  (template + logo + favicon disimpan sebagai teks base64 di `assets-src/`
  dan dipasang otomatis saat `composer install`; lihat "Aset Biner").
- Notifikasi Telegram ke admin untuk setiap kiriman baru (tanpa NIK/file).
- Lampiran privat di `storage/app/private` (di luar web root), hanya bisa
  diunduh admin yang login, dan unduhan tercatat. NIK tersamar di daftar.
- Retensi otomatis: NIK + lampiran dihapus 1 tahun setelah status
  Selesai/Ditolak/Ditutup (`php artisan tte:retensi`, terjadwal harian).
- Tombol **Reset Semua Data** di menu Pengaturan (zona bahaya) untuk
  membersihkan data contoh/mock sebelum go-live; dilindungi frasa
  konfirmasi + kata sandi admin. Lihat "Reset Data Contoh Sebelum Produksi".

## Tangkapan Layar

Semua tangkapan layar memakai data contoh fiktif.

### Beranda publik

Tiga layanan TTE untuk pegawai RSJ Sambang Lihum, tanpa login.

![Beranda publik](docs/screenshots/beranda.png)

![Beranda publik di ponsel](docs/screenshots/beranda-mobile.png)

### Form usulan

Form penerbitan TTE: identitas, pangkat/golongan, unggah KTP dan SK
jabatan, opsi dijalankan bawahan, dilindungi Turnstile.

![Form usulan penerbitan TTE](docs/screenshots/form-usulan.png)

### Dashboard admin

Statistik kiriman per jenis dan per status, serta kiriman terbaru.

![Dashboard admin](docs/screenshots/dashboard-admin.png)

### Daftar pengajuan

Pencarian, saringan jenis/status/tanggal, NIK tersamar, ekspor Excel.

![Daftar pengajuan](docs/screenshots/daftar-pengajuan.png)

### Detail pengajuan

Data pemohon, lampiran privat, ubah status, riwayat, dan tombol
WhatsApp template.

![Detail pengajuan](docs/screenshots/detail-pengajuan.png)

### Buat surat

Pilih pemohon berstatus Siap Diteruskan untuk surat kolektif atau
per pemohon (penerbitan dan perpanjangan terpisah).

![Buat surat](docs/screenshots/buat-surat.png)

### Pratinjau surat

Surat resmi ke Diskominfo dengan placeholder SRIKANDI; unduh DOCX/PDF.

![Pratinjau surat](docs/screenshots/pratinjau-surat.png)

### Pengaturan

Kunci Turnstile dan token/chat ID Telegram dikelola di sini (bukan
`.env`), lengkap status terisi/belum, ganti kata sandi, dan zona
bahaya reset data contoh.

![Menu Pengaturan](docs/screenshots/pengaturan.png)

## Kebutuhan Server

- PHP **8.3+** dengan ekstensi: `pdo_mysql`, `mbstring`, `xml`, `zip`,
  `gd`, `intl`, `bcmath`, `curl`, `fileinfo`.
- MySQL 8 / MariaDB 10.11+.
- Composer 2.
- Apache (mod_rewrite) atau Nginx + PHP-FPM; document root ke folder `public/`.
- HTTPS (wajib untuk produksi) dan akun Cloudflare untuk Turnstile.
- Tidak membutuhkan Node.js (CSS/JS ditulis sendiri, tanpa build step).

## Instalasi Manual

```bash
git clone <repo-ini> layanan-tte
cd layanan-tte
composer install --no-dev --optimize-autoloader
# composer install otomatis memasang aset biner (logo, favicon, template
# surat) dari assets-src/*.b64. Bila perlu manual: php artisan tte:pasang-aset

cp .env.example .env
# Edit .env: APP_URL dan DB_* saja. Kunci Turnstile dan Telegram
# TIDAK diisi di .env — keduanya lewat menu Pengaturan dashboard.
php artisan key:generate

# Buat database + user di MySQL, contoh:
#   CREATE DATABASE tte_rsj;
#   CREATE USER 'tte_rsj'@'localhost' IDENTIFIED BY 'kata-sandi-kuat';
#   GRANT ALL ON tte_rsj.* TO 'tte_rsj'@'localhost';

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Izin folder (sesuaikan user web server, mis. `www-data`):

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

Batas unggahan PHP (`php.ini`): `upload_max_filesize=8M`,
`post_max_size=32M`, `memory_limit=256M`.

Setelah aplikasi bisa dibuka, buat akun admin pertama di
**`https://tte.sambanglihum.com/setup`** (halaman ini terkunci permanen
setelah admin pertama dibuat), lalu login dan isi kunci Turnstile
(site key + secret key) serta token bot + chat ID Telegram di menu
**Pengaturan** dashboard — di sanalah satu-satunya tempat keduanya
diatur, bukan di `.env`. Form publik menolak kiriman selama Turnstile
belum diisi di Pengaturan, dan notifikasi Telegram hanya berjalan
setelah token + chat ID terisi di sana (uji dengan tombol
"Kirim Pesan Tes Telegram").

Cron scheduler (retensi harian) — tambahkan ke crontab user web server:

```cron
* * * * * cd /var/www/layanan-tte && php artisan schedule:run >> /dev/null 2>&1
```

## Instalasi dengan Docker

```bash
cp .env.example .env
# Isi di .env minimal: APP_URL, DB_PASSWORD, DB_ROOT_PASSWORD,
# dan APP_KEY (buat dengan: php artisan key:generate --show,
# atau biarkan kosong — container app akan membuatnya; untuk
# konsistensi antar-container sebaiknya APP_KEY diisi tetap).
docker compose up -d --build
```

Aset biner (logo, favicon, template surat) terpasang otomatis saat
build image (`composer install` di Dockerfile menjalankan
`php artisan tte:pasang-aset`), tidak ada langkah manual tambahan.

Setelah container jalan, buat akun admin pertama di `/setup`, lalu isi
kunci Turnstile dan token/chat ID Telegram lewat menu **Pengaturan**
dashboard (bukan lewat `.env`).

Aplikasi berjalan di `http://localhost:8080` (ubah pemetaan port di
`docker-compose.yml` bila perlu), MySQL tidak dibuka ke luar, data
database dan lampiran tersimpan di volume `tte-db` dan `tte-storage`.
Container `scheduler` menjalankan retensi harian. Migrasi dijalankan
otomatis saat container `app` start.

## Konfigurasi (.env)

| Variabel | Keterangan |
| --- | --- |
| `APP_URL` | URL publik, mis. `https://tte.sambanglihum.com` |
| `APP_KEY` | Kunci enkripsi Laravel (`php artisan key:generate`) |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Koneksi MySQL/MariaDB |
| `ADMIN_IDLE_MINUTES` | Sesi admin berakhir setelah tidak aktif (menit, bawaan 30) |
| `TTE_RETENTION_DAYS` | Retensi NIK + lampiran setelah status akhir (hari, bawaan 365) |
| `SESSION_SECURE_COOKIE` | Set `true` bila sudah HTTPS |

Catatan: kunci Cloudflare Turnstile (site key + secret key) dan
token bot + chat ID Telegram **tidak** diatur lewat `.env`. Keduanya
hanya dikelola admin lewat menu **Pengaturan** dashboard setelah akun
admin pertama dibuat; nilainya tersimpan di database (secret key dan
token bot terenkripsi) dan tidak ditampilkan utuh kembali. Halaman
Pengaturan menampilkan status terisi/belum untuk masing-masing.
Jangan pernah mengaktifkan `TTE_DEV_BYPASS_TURNSTILE` di produksi
(variabel itu hanya untuk pengujian lokal dan diabaikan di luar
lingkungan `local`/`testing`).

## Reverse Proxy / HTTPS (contoh Nginx)

```nginx
server {
    listen 443 ssl;
    server_name tte.sambanglihum.com;

    # ssl_certificate ...; ssl_certificate_key ...;

    root /var/www/layanan-tte/public;
    index index.php;
    client_max_body_size 32M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # Lampiran privat tidak boleh terakses langsung.
    location ^~ /storage/ { deny all; }
}
```

Bila memakai Docker di belakang reverse proxy, arahkan proxy ke
`http://127.0.0.1:8080` dan teruskan header `X-Forwarded-Proto`.

## Reset Data Contoh Sebelum Produksi

Setelah uji coba memakai data contoh/mock, bersihkan database sebelum
go-live lewat dashboard admin: **Pengaturan → Zona Bahaya → Reset
Semua Data**. Admin wajib mengetik frasa konfirmasi persis dan
memasukkan kata sandi admin saat ini.

Reset menghapus permanen seluruh pengajuan (penerbitan/perpanjangan/
laporan), lampiran beserta berkas fisiknya, surat arsip beserta berkas
DOCX/PDF hasil generate, dan riwayat status; statistik kembali nol.
Akun admin dan pengaturan Turnstile/Telegram **dipertahankan**, jadi
aplikasi langsung siap produksi setelah reset.

> ⚠ **Peringatan keras:** data yang terhapus tidak bisa dikembalikan.
> Jangan pernah menjalankan reset setelah aplikasi berisi data pegawai
> sungguhan. Bila ragu, buat backup database + `storage/app/private`
> terlebih dahulu (lihat "Backup").

## Backup

Backup berkala **database** dan **folder lampiran/surat**:

```bash
mysqldump -u tte_rsj -p tte_rsj > backup-tte-$(date +%F).sql
tar -czf backup-lampiran-$(date +%F).tar.gz storage/app/private
```

Untuk Docker: `docker compose exec db mysqldump -u root -p tte_rsj`
dan backup volume `tte-storage`. Simpan backup di lokasi terpisah dari
server aplikasi; backup berisi NIK dan file KTP pegawai.

## Keamanan

- Wajib HTTPS; set `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.
- Akun admin hanya satu; gunakan kata sandi kuat (min. 10 karakter).
  Percobaan login dibatasi, sesi berakhir saat tidak aktif.
- Jangan commit `.env`, database, lampiran, atau surat hasil generate
  ke repo (sudah dicegah `.gitignore`).
- Folder `storage/app/private` harus di luar jangkauan web; unduhan
  lampiran hanya lewat dashboard admin dan tercatat.
- Perbarui dependensi berkala: `composer update` lalu uji, dan pantau
  pembaruan keamanan Laravel/PHP.

## Aset Biner

Repo ini hanya berisi berkas teks. Aset biner — logo RSJ, lambang
Kalimantan Selatan, favicon, dan template surat DOCX — disimpan sebagai
teks base64 di `assets-src/*.b64` (daftar + checksum sha256 di
`assets-src/manifest.json`) dan di-decode ke lokasi aslinya
(`public/images/`, `public/favicon.ico`, `templates/`) oleh:

```bash
php artisan tte:pasang-aset
```

Perintah itu berjalan otomatis pada `composer install` dan
`composer update`, idempotent, memverifikasi checksum, dan tidak
membutuhkan database maupun `.env`. Berkas biner hasil decode masuk
`.gitignore`. Cara mengganti aset: lihat `assets-src/README.md`.

## Pengembangan & Pengujian

```bash
composer install   # sekaligus memasang aset dari assets-src/
cp .env.example .env   # sesuaikan DB lokal; TTE_DEV_BYPASS_TURNSTILE=true hanya lokal
php artisan key:generate
php artisan migrate
php artisan serve
php artisan test       # feature test alur inti (data fiktif, SQLite in-memory)
```

## Struktur Singkat

- `app/Http/Controllers` — publik, setup, dan admin.
- `app/Services` — Turnstile, Telegram, lampiran privat, generate surat.
- `assets-src/` — aset biner sebagai teks base64 (logo, favicon,
  template surat bersih berplaceholder SRIKANDI); dipasang ke
  `public/images/`, `public/favicon.ico`, dan `templates/` oleh
  `php artisan tte:pasang-aset`.
- `public/css/app.css`, `public/js/app.js` — tampilan aurora glass.
- `database/migrations` — skema database.
