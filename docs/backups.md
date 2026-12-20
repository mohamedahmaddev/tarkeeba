# Copies of the site

Two things are written, both from `php artisan site:backup`:

- `storage/app/backups/database-<date>-<time>.sqlite` — the SQLite database,
  copied with `VACUUM INTO` so the site keeps serving while it is written.
- `storage/app/exports/qa-<date>-<time>.json` — every question with its
  answers, the source line, the licence and the author.

The newest fourteen of each are kept; older ones are removed by the same run.

## When it runs

- **Daily, 04:00 server time:** the alwaysdata scheduled task
  `Daily copy: database + Q&A export (site:backup)` runs `deploy/backup.sh`
  and appends to `~/backup.log`.
- **On demand:** the panel screen at `/admin/export` has
  «احفظ نسخة على السيرفر», and the same screen lists the saved copies with a
  download link for each, plus the three downloads built on the spot (JSON,
  questions CSV, answers CSV).

## What it does not do

The copies sit on the same hosting account as the site, so they survive a
mistake or a bad deploy, not the loss of the account. An offsite copy needs a
mail sender first: `MAIL_MAILER` is `log`, so nothing leaves the server today.
