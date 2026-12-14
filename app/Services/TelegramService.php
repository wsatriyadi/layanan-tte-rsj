<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    public function token(): ?string
    {
        // Hanya dari menu Pengaturan (database), tidak dari .env.
        return Pengaturan::ambil('telegram_bot_token');
    }

    public function chatId(): ?string
    {
        return Pengaturan::ambil('telegram_chat_id');
    }

    public function terkonfigurasi(): bool
    {
        return filled($this->token()) && filled($this->chatId());
    }

    public function kirim(string $pesan): bool
    {
        if (! $this->terkonfigurasi()) {
            return false;
        }

        try {
            $respons = Http::timeout(10)->post(
                'https://api.telegram.org/bot'.$this->token().'/sendMessage',
                ['chat_id' => $this->chatId(), 'text' => $pesan]
            );

            return $respons->successful() && $respons->json('ok') === true;
        } catch (\Throwable $e) {
            Log::warning('Kirim Telegram gagal: '.$e->getMessage());

            return false;
        }
    }

    /** Notifikasi kiriman baru — tanpa NIK dan tanpa file. */
    public function notifikasiBaru(Pengajuan $pengajuan): void
    {
        $pesan = "Kiriman baru Layanan TTE RSJ Sambang Lihum\n"
            .'Jenis: '.$pengajuan->jenis_label."\n"
            .'Nama: '.$pengajuan->nama."\n"
            .'Kode tiket: '.$pengajuan->kode_tiket;

        $this->kirim($pesan);
    }
}
