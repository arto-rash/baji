#!/usr/bin/env bash
# Ship Baji to the fermachi box (guest app, see fermachi/DEPLOY.md for the host).
#   ./deploy/deploy.sh
# API:  /home/forge/apps/baji-api, php-fpm behind nginx on 127.0.0.1:8470, never public.
# Web:  /home/forge/apps/baji-web/current, pm2 app baji-web on 127.0.0.1:3104.
# The server's .env files are never overwritten. Seeders do not run here: the live
# database belongs to the admin panel, and seeding would undo edits and deletions.
set -euo pipefail
HOST="${BAJI_HOST:-forge@204.168.247.249}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"

echo "==> api"
rsync -az --delete --exclude .env --exclude vendor --exclude node_modules --exclude 'storage/logs/*' \
  --exclude 'storage/framework/*/*' --exclude 'database/*.sqlite' --exclude 'public/storage' --exclude 'public/css/filament' --exclude 'public/js/filament' --exclude 'public/fonts/filament' --exclude 'storage/app/*' --exclude 'bootstrap/cache/*.php' --exclude tests "$ROOT/backend/" "$HOST:/home/forge/apps/baji-api/"
ssh "$HOST" 'cd /home/forge/apps/baji-api \
  && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
  && composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
  && ! grep -q "laravel-lang/" composer.lock \
  && php artisan migrate --force && php artisan storage:link --force && php artisan filament:optimize && php artisan optimize && pm2 restart baji-reverb --update-env >/dev/null'

echo "==> web"
cd "$ROOT/frontend"
npm ci --no-audit --no-fund
rm -rf .next
npm run build
cp -R .next/static .next/standalone/.next/static
cp -R public .next/standalone/public 2>/dev/null || true
RELEASE=$(date -u +%Y%m%d%H%M%S)
tar -czf - -C .next/standalone . | ssh "$HOST" "mkdir -p /home/forge/apps/baji-web/releases/$RELEASE && tar -xz -C /home/forge/apps/baji-web/releases/$RELEASE \
  && ln -sfn /home/forge/apps/baji-web/releases/$RELEASE /home/forge/apps/baji-web/current \
  && cd /home/forge/apps && pm2 startOrRestart guests.config.js --only baji-web --update-env && pm2 save >/dev/null \
  && cd baji-web/releases && ls -1t | tail -n +4 | xargs -r rm -rf"
