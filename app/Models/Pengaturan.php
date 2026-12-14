<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Kunci yang nilainya disimpan terenkripsi di database. */
    public const KUNCI_RAHASIA = ['turnstile_secret_key', 'telegram_bot_token'];

    public static function ambil(string $kunci, ?string $bawaan = null): ?string
    {
        $baris = static::find($kunci);
        if (! $baris || $baris->nilai === null || $baris->nilai === '') {
            return $bawaan;
        }

        if (in_array($kunci, self::KUNCI_RAHASIA, true)) {
            try {
                return Crypt::decryptString($baris->nilai);
            } catch (\Throwable) {
                return $bawaan;
            }
        }

        return $baris->nilai;
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        if ($nilai !== null && $nilai !== '' && in_array($kunci, self::KUNCI_RAHASIA, true)) {
            $nilai = Crypt::encryptString($nilai);
        }

        static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}
