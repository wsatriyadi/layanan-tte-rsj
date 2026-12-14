<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    protected $table = 'lampiran';

    protected $guarded = ['id'];

    public const JENIS_LABEL = [
        'ktp' => 'File KTP',
        'sk_jabatan' => 'SK Jabatan Terakhir',
        'sk_admin' => 'SK Admin',
        'laporan' => 'Lampiran Laporan',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABEL[$this->jenis] ?? $this->jenis;
    }
}
