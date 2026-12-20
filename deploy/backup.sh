#!/usr/bin/env bash
# A daily copy of the site: the SQLite database file and a JSON export of every
# question and answer, kept under storage/app on the server. Runs from the
# panel's scheduled task; the deploy script never touches what this writes.
set -euo pipefail

export PATH="$HOME/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
APP_DIR="$HOME/tarkeeba"

echo "== backup $(date -u +%Y-%m-%dT%H:%M:%SZ)"
cd "$APP_DIR"
php artisan site:backup --keep=14
echo "== done"
