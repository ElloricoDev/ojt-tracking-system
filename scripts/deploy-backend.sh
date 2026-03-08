#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/ojt-tracking-system/backend}"

echo "Deploying backend from: ${APP_DIR}"
cd "${APP_DIR}"

php artisan down || true

composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan storage:link || true
php artisan config:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize

php artisan up

echo "Backend deployment complete."
