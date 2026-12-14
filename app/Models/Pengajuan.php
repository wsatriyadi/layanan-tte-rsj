<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected $guarded = ['id'];

    protected $casts = [
        'dijalankan_admin' => 'boolean',
        'selesai_at' => 'datetime',
        'data_sensitif_dihapus_at' => 'datetime',
    ];

    public const JENIS_LABEL = [
        'penerbitan' => 'Penerbitan TTE',
        'perpanjangan' => 'Perpanjangan TTE',
        'laporan' => 'Laporan Masalah',
    ];

    public const KATEGORI_LAPORAN = [
        'Lupa passphrase/kata sandi',
        'Sertifikat kedaluwarsa',
        'Gagal melakukan tanda tangan',
        'Akun terkunci',
        'Ganti perangkat/token',
        'Masalah lainnya',
    ];

    public const STATUS_USULAN = [
        'Baru', 'Diverifikasi', 'Perlu Perbaikan', 'Siap Diteruskan',
        'Surat Dibuat', 'Terkirim ke Kominfo', 'Selesai', 'Ditolak',
    ];

    public const STATUS_LAPORAN = [
        'Baru', 'Ditangani', 'Menunggu Pemohon',
        'Diteruskan ke Kominfo', 'Selesai', 'Ditutup',
    ];

    public const STATUS_AKHIR = ['Selesai', 'Ditolak', 'Ditutup'];

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->latest();
    }

    public function surat(): BelongsToMany
    {
        return $this->belongsToMany(Surat::class, 'surat_pengajuan');
    }

    public function statusTersedia(): array
    {
        return $this->jenis === 'laporan' ? self::STATUS_LAPORAN : self::STATUS_USULAN;
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABEL[$this->jenis] ?? $this->jenis;
    }

    public function getNikTersamarAttribute(): string
    {
        if (! $this->nik) {
            return '—';
        }

        return substr($this->nik, 0, 6).'******'.substr($this->nik, -4);
    }

    public function getWhatsappLinkAttribute(): string
    {
        return 'https://wa.me/'.$this->whatsapp;
    }

    /** Catat perubahan status + perbarui status dan waktu selesai. */
    public function ubahStatus(string $statusBaru, ?string $catatan, ?string $oleh): void
    {
        $lama = $this->status;
        $this->status = $statusBaru;
        $this->selesai_at = in_array($statusBaru, self::STATUS_AKHIR, true) ? now() : null;
        $this->save();

        RiwayatStatus::create([
            'pengajuan_id' => $this->id,
            'status_dari' => $lama,
            'status_ke' => $statusBaru,
            'catatan' => $catatan,
            'oleh' => $oleh,
        ]);
    }
}
