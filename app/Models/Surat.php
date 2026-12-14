<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Surat extends Model
{
    protected $table = 'surat';

    protected $guarded = ['id'];

    public function pengajuan(): BelongsToMany
    {
        return $this->belongsToMany(Pengajuan::class, 'surat_pengajuan');
    }

    public function getJenisLabelAttribute(): string
    {
        return $this->jenis === 'penerbitan'
            ? 'Permohonan Penerbitan Baru TTE'
            : 'Permohonan Perpanjangan TTE';
    }
}
