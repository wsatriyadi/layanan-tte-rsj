<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Pasang aset biner (logo, favicon, template surat DOCX) dari berkas
 * teks base64 di folder assets-src/ ke lokasi aslinya.
 *
 * Repo hanya menyimpan versi teks (*.b64 + manifest.json) agar seluruh
 * isi repo berupa berkas teks; berkas biner hasil decode masuk .gitignore.
 * Perintah ini idempotent, memverifikasi sha256, dan TIDAK membutuhkan
 * database maupun .env sehingga aman dijalankan otomatis dari
 * composer post-install-cmd / post-update-cmd.
 */
class PasangAset extends Command
{
    protected $signature = 'tte:pasang-aset {--force : Tulis ulang semua aset walaupun sudah terpasang dan checksum cocok}';

    protected $description = 'Decode aset biner dari assets-src/*.b64 ke lokasi aslinya (logo, favicon, template surat)';

    public function handle(): int
    {
        $manifestPath = base_path('assets-src/manifest.json');
        $manifest = is_file($manifestPath)
            ? json_decode((string) file_get_contents($manifestPath), true)
            : null;

        if (! is_array($manifest) || ! isset($manifest['aset']) || ! is_array($manifest['aset'])) {
            $this->error('assets-src/manifest.json tidak ditemukan atau tidak valid.');

            return self::FAILURE;
        }

        $gagal = 0;

        foreach ($manifest['aset'] as $aset) {
            $sumber = base_path('assets-src/'.($aset['sumber'] ?? ''));
            $tujuanRelatif = (string) ($aset['tujuan'] ?? '');
            $tujuan = base_path($tujuanRelatif);
            $sha256 = strtolower((string) ($aset['sha256'] ?? ''));

            if ($tujuanRelatif === '' || ! is_file($sumber)) {
                $this->error("Sumber aset tidak ditemukan: assets-src/".($aset['sumber'] ?? '?'));
                $gagal++;
                continue;
            }

            // Idempotent: lewati bila berkas tujuan sudah ada dan checksum cocok.
            if (! $this->option('force') && is_file($tujuan) && hash_file('sha256', $tujuan) === $sha256) {
                $this->line("Sudah terpasang: {$tujuanRelatif}");
                continue;
            }

            $isi = base64_decode((string) preg_replace('/\s+/', '', (string) file_get_contents($sumber)), true);

            if ($isi === false || hash('sha256', $isi) !== $sha256) {
                $this->error("Isi assets-src/{$aset['sumber']} rusak: checksum tidak cocok dengan manifest.");
                $gagal++;
                continue;
            }

            $folder = dirname($tujuan);
            if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
                $this->error("Tidak bisa membuat folder: {$folder}");
                $gagal++;
                continue;
            }

            // Tulis atomik lewat berkas sementara di folder yang sama.
            $sementara = $tujuan.'.tmp-'.bin2hex(random_bytes(4));
            if (file_put_contents($sementara, $isi) === false || ! rename($sementara, $tujuan)) {
                @unlink($sementara);
                $this->error("Tidak bisa menulis: {$tujuanRelatif}");
                $gagal++;
                continue;
            }
            @chmod($tujuan, 0644);

            $this->info("Terpasang: {$tujuanRelatif}");
        }

        if ($gagal > 0) {
            $this->error("{$gagal} aset gagal dipasang.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
