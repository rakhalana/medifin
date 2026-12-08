#!/usr/bin/env bash
set -euo pipefail

cd /app

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/private \
    storage/app/public \
    bootstrap/cache

if [ ! -L /app/public/storage ] && [ -f /app/artisan ]; then
    php artisan storage:link --no-interaction >/dev/null 2>&1 || true
fi

if [ "${APP_ENV:-local}" = "production" ] && [ -f /app/artisan ]; then
    rm -f bootstrap/cache/config.php

    if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ]; then
        if [ -n "${DB_DIRECT_URL:-}" ]; then
            DB_URL="${DB_DIRECT_URL}" php artisan migrate --force --no-interaction
        else
            php artisan migrate --force --no-interaction
        fi
    fi

    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

exec "$@"
