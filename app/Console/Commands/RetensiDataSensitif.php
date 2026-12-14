<?php

namespace App\Console\Commands;

use App\Models\Pengajuan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus NIK + file lampiran 1 tahun setelah status akhir (Selesai/Ditolak/Ditutup).
 * Data usulan non-sensitif dan arsip surat tetap tersimpan.
 */
class RetensiDataSensitif extends Command
{
    protected $signature = 'tte:retensi';

    protected $description = 'Hapus data sensitif (NIK + lampiran) yang melewati masa retensi';

    public function handle(): int
    {
        $batas = now()->subDays((int) config('tte.retention_days', 365));

        $daftar = Pengajuan::whereIn('status', Pengajuan::STATUS_AKHIR)
            ->whereNotNull('selesai_at')
            ->where('selesai_at', '<=', $batas)
            ->whereNull('data_sensitif_dihapus_at')
            ->with('lampiran')
            ->get();

        foreach ($daftar as $pengajuan) {
            foreach ($pengajuan->lampiran as $lampiran) {
                Storage::disk('local')->delete($lampiran->path);
                $lampiran->delete();
            }
            $pengajuan->update([
                'nik' => null,
                'data_sensitif_dihapus_at' => now(),
            ]);
        }

        $this->info('Retensi selesai: '.$daftar->count().' pengajuan dibersihkan.');

        return self::SUCCESS;
    }
}
