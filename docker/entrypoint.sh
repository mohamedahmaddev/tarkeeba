#!/bin/sh
set -e

cd /var/www/html

[ -f .env ] || cp .env.example .env

set_env() {
    key="$1"; value="$2"
    [ -n "$value" ] || return 0
    quoted="\"$(printf '%s' "$value" | sed 's/"/\\"/g')\""
    if grep -q "^${key}=" .env; then
        awk -v k="$key" -v v="$quoted" 'BEGIN{FS=OFS="="} $1==k{print k"="v; next} {print}' .env > .env.tmp && mv .env.tmp .env
    else
        printf '%s=%s\n' "$key" "$quoted" >> .env
    fi
}

set_env APP_ENV "${APP_ENV:-production}"
set_env APP_DEBUG "${APP_DEBUG:-false}"
set_env APP_URL "${APP_URL:-}"

grep -oE '^[A-Z0-9_]+=' .env.example | tr -d '=' | while read -r key; do
    eval "value=\${$key-}"
    if [ -n "$value" ]; then set_env "$key" "$value"; fi
done

grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    touch "${DB_DATABASE:-database/database.sqlite}"
fi

# Open the listening port before the slow database work, so the platform's port
# scan succeeds on a cold database. Requests that arrive during migration may
# fail briefly; everything settles once the schema work below finishes.
( while true; do
    PHP_CLI_SERVER_WORKERS=6 php artisan serve --host=127.0.0.1 --port=8000 || true
    sleep 1
  done ) &

envsubst '${PORT}' < docker/nginx.conf.template > /etc/nginx/nginx.conf
nginx -c /etc/nginx/nginx.conf -g 'daemon off;' &
NGINX_PID=$!

php artisan migrate --force || true
php artisan site:bootstrap --quiet || true
php artisan optimize --quiet 2>/dev/null || true
php artisan storage:link 2>/dev/null || true

wait "$NGINX_PID"
