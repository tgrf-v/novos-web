#!/bin/sh
set -e

echo "Starting Novos Production Boot..."

# 1. Run database migrations automatically if not disabled
if [ "${SKIP_MIGRATIONS}" != "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Migration skipped or failed, continuing..."
fi

# 2. Ensure storage symlink exists
php artisan storage:link --force || true

# 3. Optimize configuration and routes
php artisan optimize || true

# 4. Set directory permissions for web server
chown -R www-data:www-data /app/storage /app/bootstrap/cache || true
chmod -R 775 /app/storage /app/bootstrap/cache || true

echo "Novos setup complete. Starting Nginx and PHP-FPM via Supervisord..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
