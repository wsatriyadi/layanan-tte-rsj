<?php

return [
    // Kunci Turnstile dapat juga diisi lewat menu Pengaturan di dashboard admin.
    'turnstile_site_key' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret_key' => env('TURNSTILE_SECRET_KEY'),

    // Token bot + chat ID Telegram dapat juga diisi lewat menu Pengaturan.
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'telegram_chat_id' => env('TELEGRAM_CHAT_ID'),

    // HANYA untuk pengembangan/pengujian lokal. Jangan pernah aktif di produksi.
    'dev_bypass_turnstile' => filter_var(env('TTE_DEV_BYPASS_TURNSTILE', false), FILTER_VALIDATE_BOOL),

    // Sesi admin berakhir setelah tidak aktif selama menit ini.
    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),

    // Retensi data sensitif (NIK + lampiran) setelah status akhir, dalam hari.
    'retention_days' => (int) env('TTE_RETENTION_DAYS', 365),
];
