# Aset Biner (Base64)

Folder ini menyimpan aset biner aplikasi sebagai berkas teks base64,
agar seluruh isi repo berupa berkas teks:

| Berkas teks | Dipasang ke |
| --- | --- |
| `favicon.ico.b64` | `public/favicon.ico` |
| `lambang-kalsel.png.b64` | `public/images/lambang-kalsel.png` |
| `logo-rsj-sambang-lihum.png.b64` | `public/images/logo-rsj-sambang-lihum.png` |
| `surat-penerbitan.docx.b64` | `templates/surat-penerbitan.docx` |
| `surat-perpanjangan.docx.b64` | `templates/surat-perpanjangan.docx` |

`manifest.json` memuat daftar aset beserta checksum sha256-nya.

## Memasang aset

Otomatis saat `composer install` / `composer update`
(`post-install-cmd` / `post-update-cmd`). Manual, satu perintah:

```bash
php artisan tte:pasang-aset
```

Perintah ini idempotent (aset yang sudah terpasang dan checksum-nya
cocok dilewati), memverifikasi sha256, dan tidak membutuhkan database
maupun `.env`. Berkas biner hasil decode masuk `.gitignore` dan tidak
perlu di-commit.

## Mengganti aset

1. Encode berkas baru: `base64 -w 76 berkas-baru.png > assets-src/nama.png.b64`
2. Perbarui `sha256` di `manifest.json`: `sha256sum berkas-baru.png`
3. Jalankan `php artisan tte:pasang-aset --force` lalu uji aplikasi.
