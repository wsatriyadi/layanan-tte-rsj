<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function siteKey(): ?string
    {
        return Pengaturan::ambil('turnstile_site_key', config('tte.turnstile_site_key'));
    }

    public function secretKey(): ?string
    {
        return Pengaturan::ambil('turnstile_secret_key', config('tte.turnstile_secret_key'));
    }

    public function terkonfigurasi(): bool
    {
        return filled($this->siteKey()) && filled($this->secretKey());
    }

    public function bypassPengembangan(): bool
    {
        return config('tte.dev_bypass_turnstile')
            && in_array(config('app.env'), ['local', 'testing'], true);
    }

    /** Verifikasi token Turnstile ke server Cloudflare. */
    public function verifikasi(?string $token, ?string $ip): bool
    {
        if ($this->bypassPengembangan()) {
            return true;
        }

        if (! $this->terkonfigurasi() || ! $token) {
            return false;
        }

        try {
            $respons = Http::asForm()->timeout(10)->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                [
                    'secret' => $this->secretKey(),
                    'response' => $token,
                    'remoteip' => $ip,
                ]
            );

            return $respons->successful() && $respons->json('success') === true;
        } catch (\Throwable $e) {
            Log::warning('Verifikasi Turnstile gagal: '.$e->getMessage());

            return false;
        }
    }
}
