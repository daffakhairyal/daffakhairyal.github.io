#!/bin/sh
set -e

cd /var/www/html

# Pastikan .env tersedia
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

# Install vendor jika belum ada (misal saat fresh clone di server baru)
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# Generate APP_KEY otomatis jika kosong pada fresh deploy
if grep -q '^APP_KEY=$' .env 2>/dev/null; then
    php artisan key:generate --force --no-interaction || true
fi

# Pastikan folder writable
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Pastikan symlink public/storage selalu relatif (aman untuk host & Docker)
rm -rf public/storage
ln -sfn ../storage/app/public public/storage

# Tunggu MySQL siap sebelum migrasi
if [ "${DB_CONNECTION}" = "mysql" ]; then
    echo "Menunggu MySQL di ${DB_HOST:-db}:${DB_PORT:-3306}..."
    for i in $(seq 1 30); do
        if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { exit(1); }'; then
            echo "MySQL siap!"
            break
        fi
        sleep 2
    done

    php artisan migrate --force --no-interaction

    if [ "${AUTO_SEED}" = "true" ]; then
        php artisan db:seed --force --no-interaction || true
    fi
fi

# Pastikan ulang kepemilikan www-data setelah artisan migrate/seed agar PHP-FPM tidak terkena Permission Denied
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

exec "$@"
