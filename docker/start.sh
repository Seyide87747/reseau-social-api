#!/bin/sh
set -e

PORT="${PORT:-8000}"

# Adapter Apache au port injecté par Railway
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Préparer les dossiers (notamment après montage du volume persistant)
mkdir -p storage/app/public/images \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force || true

# Attendre que MySQL soit joignable puis appliquer les migrations
ATTEMPTS=0
MAX_ATTEMPTS=20
until php artisan migrate --force; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge "$MAX_ATTEMPTS" ]; then
        echo "Migrations failed after ${MAX_ATTEMPTS} attempts."
        exit 1
    fi
    echo "Waiting for database... (${ATTEMPTS}/${MAX_ATTEMPTS})"
    sleep 3
done

php artisan config:cache
php artisan route:cache

# S'assurer qu'un seul MPM Apache est actif (prefork requis pour mod_php)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

exec apache2-foreground
