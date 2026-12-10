#!/usr/bin/env bash
# Deploy تركيبة on alwaysdata from the public GitHub repo.
# Runs from the panel's scheduled task. Every step prints so the run can be
# followed from its log.
set -euo pipefail

export PATH="$HOME/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
APP_DIR="$HOME/tarkeeba"
APP_URL="${APP_URL:-https://tarkeeba.alwaysdata.net}"

echo "== run $(date -u +%Y-%m-%dT%H:%M:%SZ)"

echo "== step: source"
if [ -d "$APP_DIR/.git" ]; then
  cd "$APP_DIR"
  git fetch --depth 1 origin main
  git reset --hard origin/main
else
  cd "$HOME"
  git clone --depth 1 https://github.com/mohamedahmaddev/tarkeeba.git "$APP_DIR"
  cd "$APP_DIR"
fi
echo "commit: $(git rev-parse --short HEAD)"

echo "== step: composer"
echo "php: $(command -v php || echo none) $(php -v 2>&1 | head -1)"
if command -v composer >/dev/null 2>&1; then
  COMPOSER_BIN="composer"
elif [ -f "$HOME/composer.phar" ]; then
  COMPOSER_BIN="php $HOME/composer.phar"
else
  php -r "copy('https://getcomposer.org/installer','/tmp/ci.php');"
  php /tmp/ci.php --install-dir="$HOME" --filename=composer.phar
  COMPOSER_BIN="php $HOME/composer.phar"
fi
echo "composer: $COMPOSER_BIN"
$COMPOSER_BIN --version || true
$COMPOSER_BIN install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "== step: env"
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --force
  {
    echo "APP_ENV=production"
    echo "APP_DEBUG=false"
    echo "APP_URL=$APP_URL"
    echo "DB_CONNECTION=sqlite"
    echo "LOG_CHANNEL=daily"
    echo "LOG_LEVEL=warning"
    echo "SESSION_DRIVER=database"
    echo "CACHE_STORE=database"
    echo "QUEUE_CONNECTION=sync"
    echo "MAIL_MAILER=log"
  } >> .env
  echo "created .env"
else
  echo "kept existing .env"
fi

echo "== step: stores"
# The cache lives in a local file rather than a database table: every request
# writes to it, and a file on the same disk is cheaper than a round trip.
set_env() {
  key="$1"
  value="$2"
  if grep -q "^${key}=" .env; then
    sed -i "s|^${key}=.*|${key}=${value}|" .env
  else
    echo "${key}=${value}" >> .env
  fi
}
set_env CACHE_STORE file
echo "stores: $(grep -E '^(DB_CONNECTION|CACHE_STORE|SESSION_DRIVER)=' .env | tr '\n' ' ')"

echo "== step: storage"
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
[ -f database/database.sqlite ] || touch database/database.sqlite
php artisan storage:link >/dev/null 2>&1 || true

echo "== step: database"
php artisan migrate --force
php artisan site:bootstrap

echo "== step: harvested questions"
# Every file under database/data/qa is one batch, named after the file. The
# import is idempotent, so a deploy that changes nothing reports "unchanged"
# and writes nothing new.
for file in database/data/qa/*.json; do
  [ -f "$file" ] || continue
  echo "-- $(basename "$file")"
  php artisan qa:import "$file" --batch="$(basename "$file" .json)"
done

echo "== step: traders"
# Shops and raw-material suppliers. A directory listing is stored unverified
# and stays off the public page until an admin marks it; the import is
# idempotent, so a deploy that changes nothing reports "unchanged".
for file in database/data/traders/*; do
  [ -f "$file" ] || continue
  echo "-- $(basename "$file")"
  php artisan traders:import "$file"
done

echo "== step: tips"
# Run again after the import so a tip that came out of a thread links to it.
php artisan db:seed --class="Database\Seeders\CloneOriginalsSeeder" --force
php artisan db:seed --class="Database\Seeders\TipsSeeder" --force

echo "== step: caches"
php artisan config:cache
php artisan view:cache

echo "== done: $(git rev-parse --short HEAD)"
