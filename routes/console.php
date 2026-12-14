<?php

use Illuminate\Support\Facades\Schedule;

// Retensi data sensitif dijalankan harian (perlu cron scheduler: php artisan schedule:run).
Schedule::command('tte:retensi')->dailyAt('02:30');
