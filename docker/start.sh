#!/usr/bin/env bash
set -e

cd /var/www/html

# Default ports (keep Reverb internal port separate from Railway HTTP PORT)
export PORT="${PORT:-8080}"
export REVERB_SERVER_PORT="${REVERB_SERVER_PORT:-8081}"
export ENABLE_MQTT_SUBSCRIBE="${ENABLE_MQTT_SUBSCRIBE:-true}"
export ENABLE_MQTT_SENSOR_LISTEN="${ENABLE_MQTT_SENSOR_LISTEN:-true}"
export ENABLE_MQTT_GUARDIAN="${ENABLE_MQTT_GUARDIAN:-false}"

# Map Railway's DATABASE_URL automatically if DB_URL is not explicitly set
if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

# Generate Nginx site config from template
envsubst '${PORT} ${REVERB_SERVER_PORT}' \
    < /etc/nginx/templates/default.conf.template \
    > /etc/nginx/conf.d/default.conf

# Ensure storage directories and symlink exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force || true

# Run database migrations
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Warning: migration failed (check DB connection)."
fi

# Auto-seed once on fresh empty database (safe: skipped when users already exist)
if [ "${AUTO_SEED_IF_EMPTY:-true}" = "true" ]; then
    USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::count();" 2>/dev/null || echo "error")
    if [ "$USER_COUNT" = "0" ]; then
        echo "Users table is empty — running initial DatabaseSeeder..."
        php artisan db:seed --force || echo "Warning: seeding failed."
    fi
fi

# Cache views & routes (avoid config:cache because Blade/commands read env() directly)
php artisan view:cache || true

echo "Starting Supervisor (Nginx on port ${PORT}, Reverb on 127.0.0.1:${REVERB_SERVER_PORT})..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
