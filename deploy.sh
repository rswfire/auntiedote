#!/usr/bin/env bash
set -euo pipefail

DOMAIN="auntiedote"
APP_DIR="/home/rswfire/www/$DOMAIN"
BRANCH="main"

echo "🚀 Deploying $DOMAIN to server..."
echo "🔎 Branch: $BRANCH"
echo "📂 Directory: $APP_DIR"

cd "$APP_DIR"
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"

rm -rf node_modules public/build
npm ci
npm run build
date +%s > public/version.txt

if [ -f "composer.json" ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php artisan optimize:clear
php artisan migrate --force

# Single queue worker handles the render pipeline. See
# deploy/auntiedote-worker.service.
systemctl --user restart auntiedote-worker

echo "✅ Deploy complete — current commit: $(git rev-parse --short HEAD)"
echo "⏱ Finished at: $(date)"
