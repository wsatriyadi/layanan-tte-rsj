#!/bin/sh
set -e
cd /var/www/html

# Buat .env dari contoh bila belum ada (nilai diisi lewat environment compose).
if [ ! -f .env ]; then
    cp .env.example .env
fi

# APP_KEY wajib ada untuk enkripsi sesi & pengaturan rahasia.
if ! grep -q '^APP_KEY=base64:' .env && [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Migrasi database (menunggu MySQL siap, maks ~60 detik).
if [ "$SKIP_MIGRATE" != "1" ]; then
    i=0
    until php artisan migrate --force; do
        i=$((i + 1))
        if [ "$i" -ge 20 ]; then
            echo "Migrasi gagal setelah 20 percobaan." >&2
            exit 1
        fi
        echo "Menunggu database… ($i)"
        sleep 3
    done
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
