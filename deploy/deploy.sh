#!/usr/bin/env bash
# Deploy aplikasi E-Inventory ke server produksi.
# Pemakaian: APP_DIR=/var/www/inventory-electrical bash deploy/deploy.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/inventory-electrical}"

cd "$APP_DIR"

echo "==> Maintenance mode"
php artisan down --retry=30 || true

echo "==> Ambil kode terbaru"
git pull --ff-only

echo "==> Install dependency & build aset"
composer install --no-dev --optimize-autoloader
npm ci
npm run build

echo "==> Migrasi database"
php artisan migrate --force

echo "==> Cache produksi"
php artisan optimize

echo "==> Restart queue worker"
php artisan queue:restart

echo "==> Selesai"
php artisan up
