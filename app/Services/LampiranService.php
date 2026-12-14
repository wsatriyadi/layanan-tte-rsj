<?php

namespace App\Services;

use App\Models\Lampiran;
use App\Models\Pengajuan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LampiranService
{
    public const MIME_DIIZINKAN = ['application/pdf', 'image/jpeg', 'image/png'];

    public const UKURAN_MAKS = 2 * 1024 * 1024; // 2 MB

    /** Aturan validasi Laravel untuk file lampiran. */
    public static function aturan(bool $wajib): array
    {
        return [$wajib ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
    }

    /**
     * Periksa isi file (magic bytes lewat finfo), bukan hanya ekstensi,
     * lalu simpan ke disk privat dengan nama acak.
     */
    public function simpan(Pengajuan $pengajuan, string $jenis, UploadedFile $file): Lampiran
    {
        $mime = mime_content_type($file->getRealPath()) ?: $file->getMimeType();

        if (! in_array($mime, self::MIME_DIIZINKAN, true)) {
            throw ValidationException::withMessages([
                'lampiran' => 'Format file tidak diizinkan. Hanya PDF, JPG, atau PNG.',
            ]);
        }

        if ($file->getSize() > self::UKURAN_MAKS) {
            throw ValidationException::withMessages([
                'lampiran' => 'Ukuran file melebihi 2 MB.',
            ]);
        }

        $ekstensi = $mime === 'application/pdf' ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg');
        $namaAcak = Str::random(40).'.'.$ekstensi;
        $path = $file->storeAs('lampiran', $namaAcak, 'local');

        return Lampiran::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => $jenis,
            'nama_asli' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $mime,
            'ukuran' => $file->getSize(),
        ]);
    }

    /** Ganti lampiran sejenis (dipakai admin saat perbaikan data). */
    public function ganti(Pengajuan $pengajuan, string $jenis, UploadedFile $file): Lampiran
    {
        foreach ($pengajuan->lampiran()->where('jenis', $jenis)->get() as $lama) {
            Storage::disk('local')->delete($lama->path);
            $lama->delete();
        }

        return $this->simpan($pengajuan, $jenis, $file);
    }
}
