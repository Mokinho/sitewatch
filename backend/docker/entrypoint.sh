#!/usr/bin/env bash
set -e
cd /var/www/html

# Render gives us its public URL and the port to listen on.
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render's generated secrets are base64 of 32 random bytes — exactly what Laravel wants.
if [[ -n "$APP_KEY" && "$APP_KEY" != base64:* ]]; then
  export APP_KEY="base64:${APP_KEY}"
fi

php artisan config:cache
php artisan route:cache
php artisan migrate --force

exec apache2-foreground
