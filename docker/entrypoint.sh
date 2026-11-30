#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"

# Update Apache to listen on Render/Railway dynamic $PORT
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

# Ensure SQLite database file exists when using sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
    chmod 664 "$DB_FILE"
fi

# Ensure storage & cache permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Generate APP_KEY if not provided
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY=$(php artisan key:generate --show --no-ansi)
fi

# Run migrations cleanly
php artisan migrate --force --no-interaction

# Seed demo school if schools table is empty and demo mode is enabled
if [ "${APP_DEMO_MODE:-true}" = "true" ]; then
    SCHOOL_COUNT=$(php -r "
        require '/var/www/html/vendor/autoload.php';
        \$app = require '/var/www/html/bootstrap/app.php';
        \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\School::count();
    " 2>/dev/null || echo "0")

    if [ "$SCHOOL_COUNT" = "0" ]; then
        php artisan db:seed --force --no-interaction
    fi
fi

# Optimize config, routes & views
php artisan optimize --no-interaction

exec apache2-foreground

