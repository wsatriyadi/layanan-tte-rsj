<?php

return [
    // Kunci Turnstile dan token/chat ID Telegram TIDAK diatur lewat .env.
    // Keduanya hanya dikelola admin lewat menu Pengaturan dashboard dan
    // tersimpan di database (rahasia terenkripsi). Lihat App\Models\Pengaturan.

    // HANYA untuk pengembangan/pengujian lokal. Jangan pernah aktif di produksi.
    'dev_bypass_turnstile' => filter_var(env('TTE_DEV_BYPASS_TURNSTILE', false), FILTER_VALIDATE_BOOL),

    // Sesi admin berakhir setelah tidak aktif selama menit ini.
    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),

    // Retensi data sensitif (NIK + lampiran) setelah status akhir, dalam hari.
    'retention_days' => (int) env('TTE_RETENTION_DAYS', 365),
];
